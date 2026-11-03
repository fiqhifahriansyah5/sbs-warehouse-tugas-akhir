<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailAdjustment extends Model
{
    protected $table = 'detail_adjustment';

    protected $fillable = [
        'adjustment_id', 'barang_id',
        'stok_sebelum', 'jumlah', 'stok_sesudah',
        'harga_satuan', 'subtotal',
    ];

    public function adjustment()
    {
        return $this->belongsTo(Adjustment::class, 'adjustment_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
