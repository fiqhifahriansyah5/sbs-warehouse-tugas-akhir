<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 30)->unique();
            $table->foreignId('pengguna_id')->constrained('pengguna')->restrictOnDelete();
            $table->date('tanggal_keluar');
            $table->string('tujuan', 150)->nullable()->comment('Nama pelanggan / tujuan distribusi');
            $table->string('no_surat_jalan', 50)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['draft', 'confirmed'])->default('confirmed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_keluar');
    }
};
