<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisBarang extends Model
{
    protected $table = 'jenis_barang';

    protected $fillable = ['kode_jenis', 'nama_jenis', 'keterangan'];

    public function barang()
    {
        return $this->hasMany(Barang::class, 'jenis_barang_id');
    }
}
