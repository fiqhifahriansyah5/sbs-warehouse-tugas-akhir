<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengendalian_persediaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('pengguna_id')->constrained('pengguna')->restrictOnDelete();
            $table->integer('tahun');
            $table->integer('bulan');
            $table->decimal('permintaan_harian', 15, 4)->default(0)->comment('rata-rata permintaan harian (d)');
            $table->decimal('standar_deviasi', 15, 4)->default(0)->comment('standar deviasi permintaan (sigma_d)');
            $table->decimal('service_level', 5, 2)->default(95)->comment('service level (%)');
            $table->decimal('z_score', 8, 4)->default(1.65)->comment('nilai Z berdasarkan service level');
            $table->integer('lead_time')->default(7)->comment('waktu tunggu dalam hari (LT)');
            $table->decimal('safety_stock', 15, 4)->default(0)->comment('SS = Z * sigma_d * sqrt(LT)');
            $table->decimal('reorder_point', 15, 4)->default(0)->comment('ROP = (d * LT) + SS');
            $table->integer('stok_saat_ini')->default(0);
            $table->enum('status_stok', ['aman', 'warning', 'kritis'])->default('aman');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengendalian_persediaan');
    }
};
