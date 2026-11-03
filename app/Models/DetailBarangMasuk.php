<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailBarangMasuk extends Model
{
    protected $table = 'detail_barang_masuk';

    protected $fillable = [
        'barang_masuk_id', 'barang_id', 'jumlah',
        'harga_satuan', 'subtotal', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function barangMasuk()
    {
        return $this->belongsTo(BarangMasuk::class, 'barang_masuk_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function returKeluarDetail()
    {
        return $this->hasMany(DetailReturKeluar::class, 'detail_barang_masuk_id');
    }

    public function getJumlahDireturAttribute(): int
    {
        return (int) $this->returKeluarDetail()->sum('jumlah');
    }

    public function getSisaReturAttribute(): int
    {
        return max(0, (int) $this->jumlah - $this->jumlah_diretur);
    }
}
