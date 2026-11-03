<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengendalian_persediaan MODIFY COLUMN status_stok ENUM('aman', 'warning', 'kritis', 'habis', 'menipis') DEFAULT 'aman'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengendalian_persediaan MODIFY COLUMN status_stok ENUM('aman', 'warning', 'kritis') DEFAULT 'aman'");
        }
    }
};
