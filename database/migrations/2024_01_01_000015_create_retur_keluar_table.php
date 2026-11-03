<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur_keluar', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 30)->unique();
            $table->foreignId('pengguna_id')->constrained('pengguna')->restrictOnDelete();
            $table->date('tanggal_retur');
            $table->string('pelanggan', 150)->nullable()->comment('Nama pelanggan yang meretur');
            $table->string('no_referensi', 50)->nullable()->comment('No. Faktur / Surat Jalan asal');
            $table->string('alasan', 255)->nullable()->comment('Alasan retur: salah barang, rusak, dsb');
            $table->text('keterangan')->nullable();
            $table->enum('status', ['draft', 'confirmed'])->default('confirmed');
            $table->timestamps();
        });

        Schema::create('detail_retur_keluar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retur_keluar_id')->constrained('retur_keluar')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_retur_keluar');
        Schema::dropIfExists('retur_keluar');
    }
};
