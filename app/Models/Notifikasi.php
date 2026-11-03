<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = [
        'barang_id', 'pengguna_id', 'tipe', 'judul', 'pesan',
        'stok_saat_ini', 'rop_saat_ini', 'safety_stock_saat_ini', 'is_read', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'rop_saat_ini' => 'decimal:4',
            'safety_stock_saat_ini' => 'decimal:4',
        ];
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function markAsRead(): void
    {
        $this->update(['is_read' => true, 'read_at' => now()]);
    }

    public static function countUnread(): int
    {
        return static::where('is_read', false)->count();
    }
}
