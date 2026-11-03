<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            if (! Schema::hasColumn('notifikasi', 'safety_stock_saat_ini')) {
                $table->decimal('safety_stock_saat_ini', 15, 4)->default(0)->after('rop_saat_ini');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE notifikasi MODIFY COLUMN tipe ENUM('stok_habis', 'stok_kritis', 'stok_warning', 'stok_aman') DEFAULT 'stok_kritis'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE notifikasi MODIFY COLUMN tipe ENUM('stok_kritis', 'stok_warning', 'stok_aman') DEFAULT 'stok_kritis'");
        }

        Schema::table('notifikasi', function (Blueprint $table) {
            if (Schema::hasColumn('notifikasi', 'safety_stock_saat_ini')) {
                $table->dropColumn('safety_stock_saat_ini');
            }
        });
    }
};
