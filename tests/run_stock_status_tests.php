<?php

/**
 * SKRIP VERIFIKASI AKADEMIK & INTEGRASI PENGENDALIAN PERSEDIAAN
 * PENGUJIAN SAFETY STOCK (SS) & REORDER POINT (ROP) SEBAGAI SINGLE SOURCE OF TRUTH
 * CV SARI BUMI SAKTI (SBS WAREHOUSE)
 */

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';

use Illuminate\Contracts\Console\Kernel;

$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\Notifikasi;
use App\Models\PengendalianPersediaan;
use App\Models\Pengguna;
use App\Services\NotifikasiStokService;
use Illuminate\Support\Facades\DB;

echo "========================================================================\n";
echo "  PENGUJIAN VALIDASI INTEGRASI PENGENDALIAN PERSEDIAAN (SS & ROP)\n";
echo "  APLIKASI SBS WAREHOUSE — CV SARI BUMI SAKTI\n";
echo "========================================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertCondition($condition, $description)
{
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "  [PASS] {$description}\n";
    } else {
        $failCount++;
        echo "  [FAIL] {$description}\n";
    }
}

// ------------------------------------------------------------------------
// BAGIAN 1: PENGUJIAN PURE METHOD NotifikasiStokService::hitungStatus
// Parameter: SS = 19, ROP = 28, Stok Minimum Manual = 20
// ------------------------------------------------------------------------
echo "--- BAGIAN 1: PENGUJIAN UNIT LOGIKA STATUS PERSEDIAAN ---\n";
echo "Parameter: Safety Stock = 19, Reorder Point = 28 (Manual Min = 20)\n\n";

$ss = 19.0;
$rop = 28.0;

$testMatrix = [
    ['stok' => 0,  'expected' => 'habis',   'desc' => 'Stok = 0 -> Status HABIS (Prioritas Tertinggi)'],
    ['stok' => 1,  'expected' => 'kritis',  'desc' => 'Stok = 1 -> Status KRITIS (0 < Stok <= SS 19)'],
    ['stok' => 18, 'expected' => 'kritis',  'desc' => 'Stok = 18 -> Status KRITIS (0 < Stok <= SS 19)'],
    ['stok' => 19, 'expected' => 'kritis',  'desc' => 'Stok = 19 -> Status KRITIS (Stok tepat di batas SS 19)'],
    ['stok' => 20, 'expected' => 'menipis', 'desc' => 'Stok = 20 -> Status MENIPIS (SS 19 < Stok <= ROP 28, meskipun Stok == Min Manual 20)'],
    ['stok' => 25, 'expected' => 'menipis', 'desc' => 'Stok = 25 -> Status MENIPIS (SS 19 < Stok <= ROP 28, meskipun Stok > Min Manual 20)'],
    ['stok' => 28, 'expected' => 'menipis', 'desc' => 'Stok = 28 -> Status MENIPIS (Stok tepat di batas ROP 28)'],
    ['stok' => 29, 'expected' => 'aman',    'desc' => 'Stok = 29 -> Status AMAN (Stok > ROP 28)'],
    ['stok' => 50, 'expected' => 'aman',    'desc' => 'Stok = 50 -> Status AMAN (Stok jauh di atas ROP 28)'],
];

foreach ($testMatrix as $test) {
    $res = NotifikasiStokService::hitungStatus($test['stok'], $ss, $rop);
    assertCondition($res === $test['expected'], "{$test['desc']} [Aktual: {$res}]");
}

// ------------------------------------------------------------------------
// BAGIAN 2: PENGUJIAN INDEPENDENSI DARI STOK MINIMUM MANUAL PADA MODEL BARANG
// ------------------------------------------------------------------------
echo "\n--- BAGIAN 2: PENGUJIAN MODEL BARANG & INDEPENDENSI STOK MINIMUM MANUAL ---\n";

DB::beginTransaction();

try {
    $jenis = JenisBarang::first() ?? JenisBarang::create(['kode_jenis' => 'JB-TEST', 'nama_jenis' => 'Minyak Herbal Test']);

    $testBarang = Barang::create([
        'kode_barang' => 'TEST-SS-ROP-'.uniqid(),
        'jenis_barang_id' => $jenis->id,
        'nama_barang' => 'Minyak Sapu Jagat Test SS ROP',
        'satuan' => 'Botol',
        'kemasan' => '100 ml',
        'stok' => 20,
        'stok_minimum' => 20, // Manual Min awal = 20
        'lead_time' => 7,
        'harga_beli' => 80000,
        'harga_jual' => 125000,
        'is_active' => true,
    ]);

    $user = Pengguna::first();

    // Pasang parameter pengendalian SS = 19, ROP = 28
    PengendalianPersediaan::create([
        'barang_id' => $testBarang->id,
        'pengguna_id' => $user ? $user->id : 1,
        'tahun' => 2026,
        'bulan' => 11,
        'service_level' => 95,
        'z_score' => 1.65,
        'lead_time' => 7,
        'permintaan_harian' => 1.25,
        'standar_deviasi' => 2.5,
        'safety_stock' => 19,
        'reorder_point' => 28,
        'stok_saat_ini' => 20,
        'status_stok' => 'menipis',
        'keterangan' => 'Pengujian Otomatis SS=19, ROP=28',
    ]);

    // Refresh model & cek status awal (Stok = 20, SS = 19, ROP = 28)
    $testBarang->refresh();
    assertCondition($testBarang->status_stok === 'menipis', 'Status awal pada Model Barang (Stok=20, SS=19, ROP=28) adalah MENIPIS');
    assertCondition($testBarang->status_label === 'MENIPIS', "Status Label adalah 'MENIPIS'");
    assertCondition($testBarang->isStokMenipis() === true, 'isStokMenipis() mengembalikan true');

    // Ubah stok minimum manual menjadi 50 (seharusnya status TETAP 'menipis', TIDAK terpengaruh)
    $testBarang->update(['stok_minimum' => 50]);
    $testBarang->refresh();
    assertCondition($testBarang->status_stok === 'menipis', 'Ubah Stok Min Manual ke 50 -> Status TETAP MENIPIS (bebas dari stok_minimum manual)');

    // Ubah stok minimum manual menjadi 5 (seharusnya status TETAP 'menipis')
    $testBarang->update(['stok_minimum' => 5]);
    $testBarang->refresh();
    assertCondition($testBarang->status_stok === 'menipis', 'Ubah Stok Min Manual ke 5 -> Status TETAP MENIPIS (bebas dari stok_minimum manual)');

    // ------------------------------------------------------------------------
    // BAGIAN 3: PENGUJIAN PERUBAHAN STOK FISIK & EVALUASI NOTIFIKASI
    // ------------------------------------------------------------------------
    echo "\n--- BAGIAN 3: PENGUJIAN SIKLUS STOK FISIK & NOTIFIKASI OTOMATIS ---\n";
    $notifService = new NotifikasiStokService;

    // 1. Ubah stok ke 0 -> Harus HABIS
    $testBarang->update(['stok' => 0]);
    $testBarang->refresh();
    $notifService->evaluasiStok($testBarang);
    $notifHabis = Notifikasi::where('barang_id', $testBarang->id)->latest('id')->first();
    assertCondition($testBarang->status_stok === 'habis', 'Stok diubah ke 0 -> Status Barang adalah HABIS');
    assertCondition($notifHabis && $notifHabis->tipe === 'stok_habis', "Notifikasi terbit bertipe 'stok_habis'");

    // 2. Ubah stok ke 18 -> Harus KRITIS
    $testBarang->update(['stok' => 18]);
    $testBarang->refresh();
    $notifService->evaluasiStok($testBarang);
    $notifKritis = Notifikasi::where('barang_id', $testBarang->id)->latest('id')->first();
    assertCondition($testBarang->status_stok === 'kritis', 'Stok diubah ke 18 -> Status Barang adalah KRITIS');
    assertCondition($notifKritis && $notifKritis->tipe === 'stok_kritis', "Notifikasi terbit bertipe 'stok_kritis'");

    // 3. Ubah stok ke 25 -> Harus MENIPIS
    $testBarang->update(['stok' => 25]);
    $testBarang->refresh();
    $notifService->evaluasiStok($testBarang);
    $notifMenipis = Notifikasi::where('barang_id', $testBarang->id)->latest('id')->first();
    assertCondition($testBarang->status_stok === 'menipis', 'Stok diubah ke 25 -> Status Barang adalah MENIPIS');
    assertCondition($notifMenipis && $notifMenipis->tipe === 'stok_warning', "Notifikasi terbit bertipe 'stok_warning'");

    // 4. Ubah stok ke 50 -> Harus AMAN
    $testBarang->update(['stok' => 50]);
    $testBarang->refresh();
    $notifService->evaluasiStok($testBarang);
    $notifAman = Notifikasi::where('barang_id', $testBarang->id)->latest('id')->first();
    assertCondition($testBarang->status_stok === 'aman', 'Stok diubah ke 50 -> Status Barang adalah AMAN');
    assertCondition($notifAman && $notifAman->tipe === 'stok_aman', "Notifikasi pemulihan terbit bertipe 'stok_aman'");

} finally {
    DB::rollBack();
    echo "\n  (Database Transaction Rollback Berhasil: Data pengujian tidak mencemari basis data riil)\n";
}

echo "\n========================================================================\n";
echo "  HASIL AKHIR PENGUJIAN: {$passCount} LULUS, {$failCount} GAGAL\n";
echo "========================================================================\n";
