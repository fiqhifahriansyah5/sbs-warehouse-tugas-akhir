<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangKeluar extends Model
{
    protected $table = 'barang_keluar';

    protected $fillable = [
        'no_transaksi', 'pengguna_id', 'tanggal_keluar',
        'tujuan', 'no_surat_jalan', 'keterangan', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal_keluar' => 'date'];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailBarangKeluar::class, 'barang_keluar_id');
    }

    public function returMasuk()
    {
        return $this->hasMany(ReturMasuk::class, 'barang_keluar_id');
    }

    public function getTotalAttribute(): float
    {
        return $this->detail->sum('subtotal');
    }

    // Generate nomor transaksi otomatis: BK-YYYYMMDD-XXXX
    public static function generateNoTransaksi(): string
    {
        $prefix = 'BK-'.now()->format('Ymd').'-';
        $last = static::where('no_transaksi', 'like', $prefix.'%')
            ->orderBy('no_transaksi', 'desc')
            ->value('no_transaksi');
        $seq = $last ? (intval(substr($last, -4)) + 1) : 1;

        return $prefix.str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
