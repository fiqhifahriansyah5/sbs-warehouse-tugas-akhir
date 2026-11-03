<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjustment', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 30)->unique();
            $table->foreignId('pengguna_id')->constrained('pengguna')->restrictOnDelete();
            $table->date('tanggal_adjustment');
            $table->enum('jenis', ['penambahan', 'pengurangan'])->comment('penambahan = stok bertambah, pengurangan = stok berkurang');
            $table->string('alasan', 255)->nullable()->comment('Alasan adjustment: rusak, hilang, koreksi, dsb');
            $table->text('keterangan')->nullable();
            $table->enum('status', ['draft', 'confirmed'])->default('confirmed');
            $table->timestamps();
        });

        Schema::create('detail_adjustment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adjustment_id')->constrained('adjustment')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->integer('stok_sebelum');
            $table->integer('jumlah');
            $table->integer('stok_sesudah');
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_adjustment');
        Schema::dropIfExists('adjustment');
    }
};
