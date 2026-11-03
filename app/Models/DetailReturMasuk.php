<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailReturMasuk extends Model
{
    protected $table = 'detail_retur_masuk';

    protected $fillable = [
        'retur_masuk_id', 'detail_barang_keluar_id', 'barang_id',
        'jumlah', 'kondisi', 'harga_satuan', 'subtotal', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function returMasuk()
    {
        return $this->belongsTo(ReturMasuk::class, 'retur_masuk_id');
    }

    public function detailBarangKeluar()
    {
        return $this->belongsTo(DetailBarangKeluar::class, 'detail_barang_keluar_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function isLayak(): bool
    {
        return $this->kondisi === 'layak';
    }
}
