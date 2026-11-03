<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_supplier', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('supplier')->cascadeOnDelete();
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->integer('lead_time')->default(7)->comment('lead time supplier dalam hari');
            $table->boolean('is_primary')->default(false)->comment('supplier utama untuk barang ini');
            $table->timestamps();

            $table->unique(['barang_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_supplier');
    }
};
