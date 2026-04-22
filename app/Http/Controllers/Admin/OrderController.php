<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Tampilkan daftar pesanan
    public function index(Request $request)
    {
        $query = Order::with(['user', 'payment', 'orderItems']);

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        if ($request->has('payment_status') && $request->payment_status != '') {
            $query->whereHas('payment', function ($q) use ($request) {
                $q->where('status', $request->payment_status);
            });
        }

        if ($request->has('search') && $request->search != '') {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', '%' . $request->search . '%')
                    ->orWhereHas('user', function ($q2) use ($request) {
                        $q2->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        $orders = $query->latest()->paginate(15);

        return view('admin.orders.index', compact('orders'));
    }

    // Detail pesanan
    public function show(Order $order)
    {
        $order->load(['user', 'payment', 'orderItems.product']);
        return view('admin.orders.show', compact('order'));
    }

    // Update status pesanan
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,processing,completed,cancelled',
        ]);

        $oldStatus = $order->status;
        $newStatus = $request->status;

        // ✅ Jika order di-CANCEL → kembalikan stok
        if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
            foreach ($order->orderItems as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('stock', $item->quantity);

                    // ✅ Set is_available = true karena stok sudah kembali
                    if ($product->stock > 0 && !$product->is_available) {
                        $product->update(['is_available' => true]);
                    }
                }
            }
        }

        // ✅ Jika order di-RESTORE dari cancelled → kurangi stok kembali
        if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
            foreach ($order->orderItems as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    // Cek stok cukup sebelum restore
                    if ($product->stock < $item->quantity) {
                        return redirect()->back()
                            ->with('error', "Stok {$product->name} tidak mencukupi untuk restore pesanan ini. Stok tersisa: {$product->stock} unit.");
                    }

                    $product->decrement('stock', $item->quantity);

                    if ($product->stock <= 0) {
                        $product->update([
                            'stock'        => 0,
                            'is_available' => false,
                        ]);
                    }
                }
            }
        }

        $order->update(['status' => $newStatus]);

        // ✅ Update member level jika completed
        if ($newStatus == 'completed' && $oldStatus != 'completed') {
            $order->user->updateMemberLevel();
        }

        return redirect()->back()
            ->with('success', 'Status pesanan berhasil diupdate');
    }

    // Konfirmasi pembayaran
    public function confirmPayment(Request $request, Order $order)
    {
        $payment = $order->payment;

        if (!$payment) {
            return redirect()->back()
                ->with('error', 'Data pembayaran tidak ditemukan');
        }

        if ($payment->status == 'paid') {
            return redirect()->back()
                ->with('error', 'Pembayaran sudah dikonfirmasi sebelumnya');
        }

        $payment->update([
            'status'  => 'paid',
            'paid_at' => now(),
        ]);

        if ($order->status == 'pending') {
            $order->update(['status' => 'confirmed']);
        }

        return redirect()->back()
            ->with('success', 'Pembayaran berhasil dikonfirmasi');
    }
}
