<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update retur_keluar table (Pengembalian barang ke Supplier)
        Schema::table('retur_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('retur_keluar', 'supplier_id')) {
                $table->foreignId('supplier_id')->nullable()->after('pengguna_id')->constrained('supplier')->restrictOnDelete();
            }
            if (! Schema::hasColumn('retur_keluar', 'barang_masuk_id')) {
                $table->foreignId('barang_masuk_id')->nullable()->after('supplier_id')->constrained('barang_masuk')->restrictOnDelete();
            }
        });

        // 2. Update detail_retur_keluar table
        Schema::table('detail_retur_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_retur_keluar', 'detail_barang_masuk_id')) {
                $table->foreignId('detail_barang_masuk_id')->nullable()->after('retur_keluar_id')->constrained('detail_barang_masuk')->restrictOnDelete();
            }
            if (! Schema::hasColumn('detail_retur_keluar', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('subtotal');
            }
        });

        // 3. Update retur_masuk table (Penerimaan pengembalian barang dari Pelanggan)
        Schema::table('retur_masuk', function (Blueprint $table) {
            if (Schema::hasColumn('retur_masuk', 'supplier_id')) {
                $table->foreignId('supplier_id')->nullable()->change();
            }
            if (! Schema::hasColumn('retur_masuk', 'barang_keluar_id')) {
                $table->foreignId('barang_keluar_id')->nullable()->after('pengguna_id')->constrained('barang_keluar')->restrictOnDelete();
            }
            if (! Schema::hasColumn('retur_masuk', 'pelanggan')) {
                $table->string('pelanggan', 150)->nullable()->after('barang_keluar_id')->comment('Nama pelanggan yang meretur');
            }
        });

        // 4. Update detail_retur_masuk table
        Schema::table('detail_retur_masuk', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_retur_masuk', 'detail_barang_keluar_id')) {
                $table->foreignId('detail_barang_keluar_id')->nullable()->after('retur_masuk_id')->constrained('detail_barang_keluar')->restrictOnDelete();
            }
            if (! Schema::hasColumn('detail_retur_masuk', 'kondisi')) {
                $table->string('kondisi', 30)->default('layak')->after('jumlah')->comment('layak = masuk stok, rusak = tidak masuk stok / karantina');
            }
            if (! Schema::hasColumn('detail_retur_masuk', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('subtotal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('detail_retur_masuk', function (Blueprint $table) {
            if (Schema::hasColumn('detail_retur_masuk', 'detail_barang_keluar_id')) {
                $table->dropForeign(['detail_barang_keluar_id']);
                $table->dropColumn('detail_barang_keluar_id');
            }
            if (Schema::hasColumn('detail_retur_masuk', 'kondisi')) {
                $table->dropColumn('kondisi');
            }
            if (Schema::hasColumn('detail_retur_masuk', 'keterangan')) {
                $table->dropColumn('keterangan');
            }
        });

        Schema::table('retur_masuk', function (Blueprint $table) {
            if (Schema::hasColumn('retur_masuk', 'barang_keluar_id')) {
                $table->dropForeign(['barang_keluar_id']);
                $table->dropColumn('barang_keluar_id');
            }
            if (Schema::hasColumn('retur_masuk', 'pelanggan')) {
                $table->dropColumn('pelanggan');
            }
        });

        Schema::table('detail_retur_keluar', function (Blueprint $table) {
            if (Schema::hasColumn('detail_retur_keluar', 'detail_barang_masuk_id')) {
                $table->dropForeign(['detail_barang_masuk_id']);
                $table->dropColumn('detail_barang_masuk_id');
            }
            if (Schema::hasColumn('detail_retur_keluar', 'keterangan')) {
                $table->dropColumn('keterangan');
            }
        });

        Schema::table('retur_keluar', function (Blueprint $table) {
            if (Schema::hasColumn('retur_keluar', 'supplier_id')) {
                $table->dropForeign(['supplier_id']);
                $table->dropColumn('supplier_id');
            }
            if (Schema::hasColumn('retur_keluar', 'barang_masuk_id')) {
                $table->dropForeign(['barang_masuk_id']);
                $table->dropColumn('barang_masuk_id');
            }
        });
    }
};
