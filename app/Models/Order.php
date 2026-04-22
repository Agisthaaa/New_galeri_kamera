<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'total_amount',
        'status',
        'notes'
    ];

    // Relasi: Order punya 1 user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Order punya banyak order items
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Relasi: Order punya 1 payment
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    // Method untuk generate order number otomatis
    // Format: ORD-YYYYMMDDHHmm-XXX
    // Contoh: ORD-202604221121-001
    public static function generateOrderNumber()
    {
        // Tanggal + jam + menit saat order dibuat (realtime)
        $datetime = now()->format('YmdHi');

        // Hitung urutan order di menit yang sama (antisipasi order bersamaan)
        $prefix    = 'ORD-' . $datetime;
        $lastOrder = self::where('order_number', 'like', $prefix . '-%')->latest()->first();
        $number    = $lastOrder ? intval(substr($lastOrder->order_number, -3)) + 1 : 1;

        return $prefix . '-' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }
}
