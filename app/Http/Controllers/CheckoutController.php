<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{
    // Halaman checkout
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('info', 'Silakan login atau daftar terlebih dahulu untuk melanjutkan checkout');
        }

        $cartItems = $this->getCartItems();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda kosong');
        }

        $subtotal = $cartItems->sum('subtotal');

        // ✅ Ambil diskon member dari Laravel Session
        $memberDiscount    = Session::get('member_discount', 0);
        $memberCode        = Session::get('member_code', '');
        $discountAmount    = $subtotal * ($memberDiscount / 100);
        $total             = $subtotal - $discountAmount;

        return view('checkout.index', compact(
            'cartItems', 'subtotal', 'total',
            'memberDiscount', 'memberCode', 'discountAmount'
        ));
    }

    // Proses checkout
    public function process(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:transfer,e-wallet,manual',
            'payment_type'   => 'required|in:full,dp',
            'notes'          => 'nullable|string|max:500',
        ]);

        $cartItems = $this->getCartItems();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda kosong');
        }

        // ✅ Validasi stok sebelum checkout (cegah race condition)
        foreach ($cartItems as $item) {
            $product = Product::lockForUpdate()->find($item->product_id);

            if (!$product) {
                return redirect()->route('cart.index')
                    ->with('error', 'Produk tidak ditemukan, silakan periksa keranjang Anda.');
            }

            if ($product->stock < $item->quantity) {
                return redirect()->route('cart.index')
                    ->with('error', "Stok {$product->name} tidak mencukupi. Tersisa {$product->stock} unit, Anda minta {$item->quantity} unit.");
            }
        }

        $subtotal = $cartItems->sum('subtotal');

        // ✅ Ambil diskon member dari Laravel Session
        $memberDiscount  = Session::get('member_discount', 0);
        $memberCode      = Session::get('member_code', '');
        $discountAmount  = $subtotal * ($memberDiscount / 100);
        $totalAmount     = $subtotal - $discountAmount;

        // Hitung DP jika payment_type = dp
        $dpAmount        = null;
        $remainingAmount = null;
        $paymentAmount   = $totalAmount;

        if ($request->payment_type == 'dp') {
            $dpAmount        = $totalAmount * 0.3;
            $remainingAmount = $totalAmount - $dpAmount;
            $paymentAmount   = $dpAmount;
        }

        DB::beginTransaction();
        try {
            // Buat order
            $order = Order::create([
                'order_number'    => Order::generateOrderNumber(),
                'user_id'         => Auth::id(),
                'subtotal_amount' => $subtotal,         // subtotal sebelum diskon
                'discount_amount' => $discountAmount,   // jumlah diskon
                'member_code'     => $memberCode,       // kode member yang dipakai
                'total_amount'    => $totalAmount,      // total setelah diskon
                'status'          => 'pending',
                'notes'           => $request->notes,
            ]);

            // Buat order items + ✅ KURANGI STOK
            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'product_id'   => $item->product_id,
                    'quantity'     => $item->quantity,
                    'duration'     => $item->duration,
                    'rental_date'  => $item->rental_date,
                    'rental_start' => $item->rental_start,
                    'rental_end'   => $item->rental_end,
                    'price'        => $item->price,
                    'subtotal'     => $item->subtotal,
                ]);

                // ✅ Kurangi stok produk
                Product::where('id', $item->product_id)
                    ->decrement('stock', $item->quantity);

                // ✅ Update is_available jika stok habis
                $updatedProduct = Product::find($item->product_id);
                if ($updatedProduct->stock <= 0) {
                    $updatedProduct->update([
                        'stock'        => 0,
                        'is_available' => false,
                    ]);
                }
            }

            // Buat payment record
            Payment::create([
                'order_id'         => $order->id,
                'payment_method'   => $request->payment_method,
                'payment_type'     => $request->payment_type,
                'dp_amount'        => $dpAmount,
                'remaining_amount' => $remainingAmount,
                'amount'           => $paymentAmount,
                'status'           => 'pending',
            ]);

            // ✅ Hapus cart dan bersihkan session diskon member
            Cart::where('user_id', Auth::id())->delete();
            Session::forget('member_discount');
            Session::forget('member_code');
            Session::forget('member_user_id');

            DB::commit();

            return redirect()->route('orders.show', $order->order_number)
                ->with('success', 'Pesanan berhasil dibuat! Silakan lakukan pembayaran.');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // Halaman riwayat pesanan user
    public function orders()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with(['orderItems.product', 'payment'])
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    // Detail pesanan
    public function show($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->with(['orderItems.product', 'payment'])
            ->firstOrFail();

        return view('orders.show', compact('order'));
    }

    // Upload bukti pembayaran
    public function uploadPayment(Request $request, $orderNumber)
    {
        $request->validate([
            'proof_image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $order = Order::where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($order->payment->status == 'paid') {
            return redirect()->back()->with('error', 'Pembayaran sudah dikonfirmasi');
        }

        if ($request->hasFile('proof_image')) {
            $file     = $request->file('proof_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/payments'), $filename);

            $order->payment->update([
                'proof_image' => $filename,
            ]);
        }

        return redirect()->back()->with('success', 'Bukti pembayaran berhasil diupload. Menunggu konfirmasi admin.');
    }

    // Cetak struk pesanan
    public function printReceipt($orderNumber)
    {
        $user = Auth::user();

        $query = Order::where('order_number', $orderNumber)
            ->with(['orderItems.product', 'payment', 'user']);

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $order = $query->firstOrFail();

        if ($order->payment->status != 'paid') {
            if ($user->role === 'admin') {
                return redirect()->route('admin.orders.show', $order->id)
                    ->with('error', 'Struk hanya bisa dicetak setelah pembayaran dikonfirmasi');
            }
            return redirect()->route('orders.show', $orderNumber)
                ->with('error', 'Struk hanya bisa dicetak setelah pembayaran dikonfirmasi oleh admin');
        }

        return view('orders.receipt', compact('order'));
    }

    // Download struk sebagai PDF
    public function downloadReceiptPDF($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->with(['orderItems.product', 'payment', 'user'])
            ->firstOrFail();

        if ($order->payment->status != 'paid') {
            return redirect()->route('orders.show', $orderNumber)
                ->with('error', 'Struk hanya bisa dicetak setelah pembayaran dikonfirmasi oleh admin');
        }

        return redirect()->route('orders.receipt', $orderNumber);
    }

    // Helper: Ambil cart items
    private function getCartItems()
    {
        return Cart::where('user_id', Auth::id())->with('product')->get();
    }
}
