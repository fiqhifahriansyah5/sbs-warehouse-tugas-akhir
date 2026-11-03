<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peramalan', function (Blueprint $table) {
            $table->decimal('mse', 15, 4)->nullable()->default(0)->after('mad')->comment('Mean Squared Error');
            $table->string('mode', 20)->nullable()->default('otomatis')->after('keterangan')->comment('Mode pemilihan alpha: otomatis / manual');
            $table->string('sumber_alpha', 30)->nullable()->default('optimasi')->after('mode')->comment('Sumber alpha: optimasi / sementara / manual');
            $table->integer('bulan_observasi')->nullable()->default(0)->after('sumber_alpha')->comment('Jumlah bulan observasi data historis');
            $table->integer('periode_evaluasi')->nullable()->default(0)->after('bulan_observasi')->comment('Jumlah periode evaluasi error yang valid');
        });
    }

    public function down(): void
    {
        Schema::table('peramalan', function (Blueprint $table) {
            $table->dropColumn(['mse', 'mode', 'sumber_alpha', 'bulan_observasi', 'periode_evaluasi']);
        });
    }
};

