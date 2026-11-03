<?php

use App\Http\Controllers\AdjustmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangKeluarController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JenisBarangController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PengendalianPersediaanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PeramalanController;
use App\Http\Controllers\ReturKeluarController;
use App\Http\Controllers\ReturMasukController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// =============================================
// GUEST Routes (hanya bisa diakses tanpa login)
// =============================================
Route::middleware('guest')->group(function () {
    Route::get('/', fn() => redirect()->route('login'));
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// =============================================
// AUTHENTICATED Routes (butuh login)
// =============================================
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifikasi (Akses Bersama)
    Route::post('notifikasi/{notifikasi}/read', [NotifikasiController::class, 'markAsRead'])->name('notifikasi.read');
    Route::post('notifikasi/read-all', [NotifikasiController::class, 'markAllAsRead'])->name('notifikasi.read-all');

    // ==========================================
    // ADMIN & PETUGAS Routes (Akses Bersama)
    // ==========================================
    Route::middleware('role:admin,petugas')->group(function () {
        // Master Data (Barang, Jenis Barang, Supplier)
        Route::resource('barang', BarangController::class);
        Route::resource('jenis-barang', JenisBarangController::class);
        Route::resource('supplier', SupplierController::class);

        // Transaksi Barang Masuk & Keluar
        Route::resource('barang-masuk', BarangMasukController::class);
        Route::resource('barang-keluar', BarangKeluarController::class);

        // Transaksi Adjustment & Retur
        Route::resource('adjustment', AdjustmentController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

        // Data AJAX untuk Retur Keluar & Masuk
        Route::get('retur-keluar/barang-masuk-by-supplier/{supplier}', [ReturKeluarController::class, 'getBarangMasukBySupplier'])->name('retur-keluar.barang-masuk-by-supplier');
        Route::get('retur-keluar/barang-masuk-detail/{barangMasuk}', [ReturKeluarController::class, 'getBarangMasukDetail'])->name('retur-keluar.barang-masuk-detail');
        Route::get('retur-masuk/barang-keluar-detail/{barangKeluar}', [ReturMasukController::class, 'getBarangKeluarDetail'])->name('retur-masuk.barang-keluar-detail');

        Route::resource('retur-masuk', ReturMasukController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::resource('retur-keluar', ReturKeluarController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

        // Laporan
        Route::get('laporan/stok', [LaporanController::class, 'stok'])->name('laporan.stok');
        Route::get('laporan/barang-masuk', [LaporanController::class, 'barangMasuk'])->name('laporan.barang-masuk');
        Route::get('laporan/barang-keluar', [LaporanController::class, 'barangKeluar'])->name('laporan.barang-keluar');
        Route::get('laporan/adjustment', [LaporanController::class, 'adjustment'])->name('laporan.adjustment');
        Route::get('laporan/retur-masuk', [LaporanController::class, 'returMasuk'])->name('laporan.retur-masuk');
        Route::get('laporan/retur-keluar', [LaporanController::class, 'returKeluar'])->name('laporan.retur-keluar');
    });

    // ==========================================
    // ADMIN ONLY Routes (Akses Khusus Admin)
    // ==========================================
    Route::middleware('role:admin')->group(function () {
        // Pengendalian & Peramalan
        Route::get('peramalan', [PeramalanController::class, 'index'])->name('peramalan.index');
        Route::post('peramalan', [PeramalanController::class, 'store'])->name('peramalan.store');

        Route::get('pengendalian-persediaan', [PengendalianPersediaanController::class, 'index'])->name('pengendalian-persediaan.index');
        Route::post('pengendalian-persediaan', [PengendalianPersediaanController::class, 'store'])->name('pengendalian-persediaan.store');

        // Manajemen Pengguna
        Route::resource('pengguna', PenggunaController::class);
    });
});

