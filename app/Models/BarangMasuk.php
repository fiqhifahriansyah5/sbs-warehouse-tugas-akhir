<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';

    protected $fillable = [
        'no_transaksi', 'supplier_id', 'pengguna_id',
        'tanggal_masuk', 'no_surat_jalan', 'keterangan', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal_masuk' => 'date'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailBarangMasuk::class, 'barang_masuk_id');
    }

    public function returKeluar()
    {
        return $this->hasMany(ReturKeluar::class, 'barang_masuk_id');
    }

    public function getTotalAttribute(): float
    {
        return $this->detail->sum('subtotal');
    }

    // Generate nomor transaksi otomatis: BM-YYYYMMDD-XXXX
    public static function generateNoTransaksi(): string
    {
        $prefix = 'BM-'.now()->format('Ymd').'-';
        $last = static::where('no_transaksi', 'like', $prefix.'%')
            ->orderBy('no_transaksi', 'desc')
            ->value('no_transaksi');
        $seq = $last ? (intval(substr($last, -4)) + 1) : 1;

        return $prefix.str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
