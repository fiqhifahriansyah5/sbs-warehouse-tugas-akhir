<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode_barang', 30)->unique();
            $table->foreignId('jenis_barang_id')->constrained('jenis_barang')->restrictOnDelete();
            $table->string('nama_barang', 150);
            $table->string('satuan', 30); // Pcs, Liter, Kg, Botol, Jeriken
            $table->string('kemasan', 50)->nullable(); // 60ml, 100ml, 250ml, 1L, 5L, dst.
            $table->text('deskripsi')->nullable();
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->integer('lead_time')->default(7)->comment('dalam hari');
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->string('lokasi_rak', 50)->nullable();
            $table->string('foto')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
