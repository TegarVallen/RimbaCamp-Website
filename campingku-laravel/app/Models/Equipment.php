<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $fillable = ['name', 'category', 'price_per_day', 'stock', 'description', 'icon'];

    // Relasi: satu alat punya banyak pesanan
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** Jumlah unit yang dipesan pada rentang tanggal */
    public function bookedQty(string $start, string $end): int
    {
        return (int) $this->orders()
            ->whereIn('status', Order::ACTIVE)
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->sum('qty');
    }

    public function availableQty(string $start, string $end): int
    {
        return max(0, $this->stock - $this->bookedQty($start, $end));
    }
}
