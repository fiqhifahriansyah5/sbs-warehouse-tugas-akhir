<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjustment extends Model
{
    protected $table = 'adjustment';

    protected $fillable = [
        'no_transaksi', 'pengguna_id', 'tanggal_adjustment',
        'jenis', 'alasan', 'keterangan', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal_adjustment' => 'date'];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailAdjustment::class, 'adjustment_id');
    }

    public function getTotalAttribute(): float
    {
        return $this->detail->sum('subtotal');
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            'penambahan' => 'Penambahan',
            'pengurangan' => 'Pengurangan',
            default => ucfirst($this->jenis),
        };
    }

    // Generate nomor transaksi otomatis: ADJ-YYYYMMDD-XXXX
    public static function generateNoTransaksi(): string
    {
        $prefix = 'ADJ-'.now()->format('Ymd').'-';
        $last = static::where('no_transaksi', 'like', $prefix.'%')
            ->orderBy('no_transaksi', 'desc')
            ->value('no_transaksi');
        $seq = $last ? (intval(substr($last, -4)) + 1) : 1;

        return $prefix.str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
