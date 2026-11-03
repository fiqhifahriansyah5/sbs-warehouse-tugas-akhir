<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->enum('tipe', ['stok_habis', 'stok_kritis', 'stok_warning', 'stok_aman'])->default('stok_kritis');
            $table->string('judul', 200);
            $table->text('pesan');
            $table->integer('stok_saat_ini');
            $table->decimal('rop_saat_ini', 15, 4)->default(0);
            $table->decimal('safety_stock_saat_ini', 15, 4)->default(0);
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
