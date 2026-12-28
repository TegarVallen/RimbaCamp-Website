<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = ['Menunggu', 'Disetujui', 'Selesai', 'Dibatalkan'];
    public const ACTIVE = ['Menunggu', 'Disetujui'];

    protected $fillable = ['equipment_id', 'customer_name', 'phone', 'qty', 'start_date', 'end_date', 'total', 'status'];

    protected $casts = ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d'];

    // Relasi: satu pesanan milik satu alat
    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'Menunggu' => 'badge-warning',
            'Disetujui' => 'badge-info',
            'Selesai' => 'badge-success',
            default => 'badge-danger',
        };
    }
}
