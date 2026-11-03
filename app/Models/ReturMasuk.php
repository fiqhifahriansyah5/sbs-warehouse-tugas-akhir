<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturMasuk extends Model
{
    protected $table = 'retur_masuk';

    protected $fillable = [
        'no_transaksi', 'pengguna_id', 'barang_keluar_id', 'pelanggan',
        'supplier_id', 'tanggal_retur', 'no_referensi', 'alasan', 'keterangan', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal_retur' => 'date'];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function barangKeluar()
    {
        return $this->belongsTo(BarangKeluar::class, 'barang_keluar_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailReturMasuk::class, 'retur_masuk_id');
    }

    public function getTotalAttribute(): float
    {
        return (float) $this->detail->sum('subtotal');
    }

    // Generate nomor transaksi otomatis: RM-YYYYMMDD-XXXX
    public static function generateNoTransaksi(): string
    {
        $prefix = 'RM-'.now()->format('Ymd').'-';
        $last = static::where('no_transaksi', 'like', $prefix.'%')
            ->orderBy('no_transaksi', 'desc')
            ->value('no_transaksi');
        $seq = $last ? (intval(substr($last, -4)) + 1) : 1;

        return $prefix.str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
