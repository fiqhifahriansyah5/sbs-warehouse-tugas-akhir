<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'nama', 'username', 'email', 'password', 'role', 'foto', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relasi
    public function barangMasuk()
    {
        return $this->hasMany(BarangMasuk::class, 'pengguna_id');
    }

    public function barangKeluar()
    {
        return $this->hasMany(BarangKeluar::class, 'pengguna_id');
    }

    public function adjustment()
    {
        return $this->hasMany(Adjustment::class, 'pengguna_id');
    }

    public function returMasuk()
    {
        return $this->hasMany(ReturMasuk::class, 'pengguna_id');
    }

    public function returKeluar()
    {
        return $this->hasMany(ReturKeluar::class, 'pengguna_id');
    }

    public function peramalan()
    {
        return $this->hasMany(Peramalan::class, 'pengguna_id');
    }

    public function pengendalianPersediaan()
    {
        return $this->hasMany(PengendalianPersediaan::class, 'pengguna_id');
    }

    // Scopes
    public function scopeAdmin($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopePetugas($query)
    {
        return $query->where('role', 'petugas');
    }

    // Helper
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }
}
