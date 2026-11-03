<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengendalianPersediaan extends Model
{
    protected $table = 'pengendalian_persediaan';

    protected $fillable = [
        'barang_id', 'pengguna_id', 'tahun', 'bulan',
        'permintaan_harian', 'standar_deviasi', 'service_level',
        'z_score', 'lead_time', 'safety_stock', 'reorder_point',
        'stok_saat_ini', 'status_stok', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'permintaan_harian' => 'decimal:2',
            'standar_deviasi' => 'decimal:2',
            'service_level' => 'decimal:2',
            'z_score' => 'decimal:2',
            'safety_stock' => 'integer',
            'reorder_point' => 'integer',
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

    public function getBadgeStatusAttribute(): string
    {
        return match ($this->status_stok) {
            'kritis' => 'danger',
            'warning' => 'warning',
            default => 'success',
        };
    }
}
