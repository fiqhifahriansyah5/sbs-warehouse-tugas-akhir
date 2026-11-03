<?php

namespace App\Models;

use App\Services\NotifikasiStokService;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';

    public const DAFTAR_SATUAN = [
        'Botol',
        'Jeriken',
        'Dus / Box',
        'Pcs',
        'Pack',
        'Kaleng',
        'Tube',
        'Sachet',
        'Liter',
        'Kg',
    ];

    protected $fillable = [
        'kode_barang', 'jenis_barang_id', 'nama_barang', 'satuan', 'kemasan',
        'deskripsi', 'stok', 'stok_minimum', 'lead_time',
        'harga_beli', 'harga_jual', 'lokasi_rak', 'foto', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
        ];
    }

    // Relasi
    public function jenisBarang()
    {
        return $this->belongsTo(JenisBarang::class, 'jenis_barang_id');
    }

    public function supplier()
    {
        return $this->belongsToMany(Supplier::class, 'barang_supplier')
            ->withPivot('harga_beli', 'lead_time', 'is_primary')
            ->withTimestamps();
    }

    public function supplierUtama()
    {
        return $this->belongsToMany(Supplier::class, 'barang_supplier')
            ->wherePivot('is_primary', true)
            ->withPivot('harga_beli', 'lead_time', 'is_primary')
            ->withTimestamps();
    }

    public function detailBarangMasuk()
    {
        return $this->hasMany(DetailBarangMasuk::class, 'barang_id');
    }

    public function detailBarangKeluar()
    {
        return $this->hasMany(DetailBarangKeluar::class, 'barang_id');
    }

    public function detailReturMasuk()
    {
        return $this->hasMany(DetailReturMasuk::class, 'barang_id');
    }

    public function detailReturKeluar()
    {
        return $this->hasMany(DetailReturKeluar::class, 'barang_id');
    }

    public function detailAdjustment()
    {
        return $this->hasMany(DetailAdjustment::class, 'barang_id');
    }

    public function peramalan()
    {
        return $this->hasMany(Peramalan::class, 'barang_id');
    }

    public function pengendalianPersediaan()
    {
        return $this->hasMany(PengendalianPersediaan::class, 'barang_id');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'barang_id');
    }

    // Helper Methods
    public function getLatestPengendalianAttribute(): ?PengendalianPersediaan
    {
        if ($this->relationLoaded('pengendalianPersediaan')) {
            return $this->pengendalianPersediaan->sortByDesc('id')->first();
        }

        return $this->pengendalianPersediaan()->latest('id')->first();
    }

    public function getStatusStokAttribute(): string
    {
        $pengendalian = $this->latest_pengendalian;
        $rop = ($pengendalian && (float) $pengendalian->reorder_point > 0)
            ? (float) $pengendalian->reorder_point
            : null;
        $safetyStock = ($pengendalian && $pengendalian->safety_stock !== null)
            ? (float) $pengendalian->safety_stock
            : null;

        return NotifikasiStokService::hitungStatus((int) $this->stok, $safetyStock, $rop);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_stok) {
            'habis' => 'HABIS',
            'kritis' => 'KRITIS',
            'menipis', 'warning' => 'MENIPIS',
            default => 'AMAN',
        };
    }

    public function isStokHabis(): bool
    {
        return $this->status_stok === 'habis';
    }

    public function isStokKritis(): bool
    {
        return $this->status_stok === 'kritis';
    }

    public function isStokMenipis(): bool
    {
        return $this->status_stok === 'menipis' || $this->status_stok === 'warning';
    }

    public function isStokWarning(): bool
    {
        return $this->isStokMenipis();
    }

    public function isStokAman(): bool
    {
        return $this->status_stok === 'aman';
    }
}
