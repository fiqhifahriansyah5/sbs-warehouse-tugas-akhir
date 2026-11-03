<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailBarangKeluar extends Model
{
    protected $table = 'detail_barang_keluar';

    protected $fillable = [
        'barang_keluar_id', 'barang_id', 'jumlah',
        'harga_satuan', 'subtotal', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function barangKeluar()
    {
        return $this->belongsTo(BarangKeluar::class, 'barang_keluar_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function returMasukDetail()
    {
        return $this->hasMany(DetailReturMasuk::class, 'detail_barang_keluar_id');
    }

    public function getJumlahDireturAttribute(): int
    {
        return (int) $this->returMasukDetail()->sum('jumlah');
    }

    public function getSisaReturAttribute(): int
    {
        return max(0, (int) $this->jumlah - $this->jumlah_diretur);
    }
}
