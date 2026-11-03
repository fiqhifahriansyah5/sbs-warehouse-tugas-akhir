<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peramalan extends Model
{
    protected $table = 'peramalan';

    protected $fillable = [
        'barang_id', 'pengguna_id', 'tahun', 'bulan', 'alpha',
        'permintaan_aktual', 'nilai_peramalan', 'error', 'mad', 'mse', 'mape',
        'is_forecast', 'keterangan', 'mode', 'sumber_alpha', 'bulan_observasi', 'periode_evaluasi',
    ];

    protected function casts(): array
    {
        return [
            'is_forecast' => 'boolean',
            'alpha' => 'decimal:4',
            'permintaan_aktual' => 'decimal:4',
            'nilai_peramalan' => 'decimal:4',
            'error' => 'decimal:4',
            'mad' => 'decimal:4',
            'mse' => 'decimal:4',
            'mape' => 'decimal:4',
            'bulan_observasi' => 'integer',
            'periode_evaluasi' => 'integer',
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

    public function getNamaBulanAttribute(): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $bulan[$this->bulan] ?? '';
    }
}
