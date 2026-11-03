<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'supplier';

    protected $fillable = [
        'kode_supplier', 'nama_supplier', 'kontak_person',
        'telepon', 'email', 'alamat', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function barang()
    {
        return $this->belongsToMany(Barang::class, 'barang_supplier')
            ->withPivot('harga_beli', 'lead_time', 'is_primary')
            ->withTimestamps();
    }

    public function barangMasuk()
    {
        return $this->hasMany(BarangMasuk::class, 'supplier_id');
    }

    public function returKeluar()
    {
        return $this->hasMany(ReturKeluar::class, 'supplier_id');
    }

    public function returMasuk()
    {
        return $this->hasMany(ReturMasuk::class, 'supplier_id');
    }
}
