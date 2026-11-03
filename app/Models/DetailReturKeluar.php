<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailReturKeluar extends Model
{
    protected $table = 'detail_retur_keluar';

    protected $fillable = [
        'retur_keluar_id', 'detail_barang_masuk_id', 'barang_id',
        'jumlah', 'harga_satuan', 'subtotal', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function returKeluar()
    {
        return $this->belongsTo(ReturKeluar::class, 'retur_keluar_id');
    }

    public function detailBarangMasuk()
    {
        return $this->belongsTo(DetailBarangMasuk::class, 'detail_barang_masuk_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
