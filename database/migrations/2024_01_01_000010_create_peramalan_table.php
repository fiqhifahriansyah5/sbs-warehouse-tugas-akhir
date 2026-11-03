<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peramalan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('pengguna_id')->constrained('pengguna')->restrictOnDelete();
            $table->integer('tahun');
            $table->integer('bulan');
            $table->decimal('alpha', 5, 4)->comment('nilai alpha SES (0-1)');
            $table->decimal('permintaan_aktual', 15, 4)->default(0)->comment('data aktual periode ini');
            $table->decimal('nilai_peramalan', 15, 4)->default(0)->comment('F_t hasil SES');
            $table->decimal('error', 15, 4)->default(0)->comment('Y_t - F_t');
            $table->decimal('mad', 15, 4)->default(0)->comment('Mean Absolute Deviation');
            $table->decimal('mape', 8, 4)->default(0)->comment('Mean Absolute Percentage Error (%)');
            $table->boolean('is_forecast')->default(false)->comment('true jika ini adalah hasil peramalan ke depan');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peramalan');
    }
};
