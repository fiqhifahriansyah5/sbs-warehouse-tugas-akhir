<?php

use App\Services\PeramalanSesService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$service = new PeramalanSesService;
$passed = 0;
$failed = 0;

function assertCondition(bool $cond, string $message, &$passed, &$failed): void
{
    if ($cond) {
        $passed++;
        echo "  [PASS] {$message}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$message}\n";
    }
}

echo "====================================================================\n";
echo "   PENGUJIAN MODUL PERAMALAN SES & EVALUASI ALPHA 1-12 BULAN\n";
echo "====================================================================\n\n";

// Skenario data 12 bulan acuan
$sample12 = [
    1 => 45.0, 2 => 52.0, 3 => 48.0, 4 => 60.0, 5 => 55.0, 6 => 62.0,
    7 => 58.0, 8 => 65.0, 9 => 70.0, 10 => 68.0, 11 => 72.0, 12 => 75.0,
];

// 1. PENGUJIAN SELURUH SKENARIO 1 SAMPAI 12 BULAN
for ($m = 1; $m <= 12; $m++) {
    echo "--- Skenario {$m} Bulan Observasi ---\n";
    $subset = array_slice($sample12, 0, $m, true);

    // A. Mode Otomatis
    $evalOto = $service->evaluateAllAlphas($subset, 2026, 'otomatis');
    assertCondition($evalOto['has_data'] === true, "M={$m}: has_data is true", $passed, $failed);
    assertCondition($evalOto['bulan_observasi'] === $m, "M={$m}: bulan_observasi matches {$m}", $passed, $failed);
    assertCondition(count($evalOto['candidates']) === 9, "M={$m}: contains 9 candidates", $passed, $failed);

    if ($m === 1) {
        assertCondition($evalOto['tier'] === 1, 'M=1: Tier 1 (Data Sangat Terbatas)', $passed, $failed);
        assertCondition($evalOto['sumber_alpha'] === 'sementara', "M=1: Sumber alpha 'sementara'", $passed, $failed);
        assertCondition($evalOto['selected_alpha'] === 0.2, 'M=1: Default alpha fallback 0.2', $passed, $failed);
        assertCondition($evalOto['periode_evaluasi'] === 0, 'M=1: Periode evaluasi 0', $passed, $failed);
        assertCondition($evalOto['can_evaluate'] === false, 'M=1: can_evaluate is false', $passed, $failed);
        assertCondition($evalOto['active_result']['next_forecast'] == 45.0, 'M=1: Next forecast F_2 = A_1 = 45.0', $passed, $failed);
    } elseif ($m === 2) {
        assertCondition($evalOto['tier'] === 2, 'M=2: Tier 2 (Evaluasi Identik F_2=A_1)', $passed, $failed);
        assertCondition($evalOto['sumber_alpha'] === 'sementara', "M=2: Sumber alpha 'sementara'", $passed, $failed);
        assertCondition($evalOto['selected_alpha'] === 0.2, 'M=2: Default alpha fallback 0.2', $passed, $failed);
        assertCondition($evalOto['periode_evaluasi'] === 1, 'M=2: Periode evaluasi 1', $passed, $failed);
        assertCondition($evalOto['can_evaluate'] === false, 'M=2: can_evaluate is false', $passed, $failed);

        // Periksa bahwa seluruh 9 kandidat menghasilkan MAD yang sama di m=2
        $mads = array_map(fn ($c) => $c['metrics']['mad'], $evalOto['candidates']);
        assertCondition(count(array_unique($mads)) === 1, 'M=2: Semua 9 kandidat alpha memiliki MAD yang identik', $passed, $failed);
    } elseif ($m >= 3 && $m <= 5) {
        assertCondition($evalOto['tier'] === 3, "M={$m}: Tier 3 (Evaluasi Awal)", $passed, $failed);
        assertCondition($evalOto['sumber_alpha'] === 'optimasi_awal', "M={$m}: Sumber alpha 'optimasi_awal'", $passed, $failed);
        assertCondition($evalOto['periode_evaluasi'] === ($m - 1), "M={$m}: Periode evaluasi = ".($m - 1), $passed, $failed);
        assertCondition($evalOto['can_evaluate'] === true, "M={$m}: can_evaluate is true", $passed, $failed);
        assertCondition($evalOto['is_optimal'] === true, "M={$m}: is_optimal is true", $passed, $failed);
    } else { // 6-12
        assertCondition($evalOto['tier'] === 4, "M={$m}: Tier 4 (Data Memadai)", $passed, $failed);
        assertCondition($evalOto['sumber_alpha'] === 'optimasi', "M={$m}: Sumber alpha 'optimasi'", $passed, $failed);
        assertCondition($evalOto['periode_evaluasi'] === ($m - 1), "M={$m}: Periode evaluasi = ".($m - 1), $passed, $failed);
        assertCondition($evalOto['can_evaluate'] === true, "M={$m}: can_evaluate is true", $passed, $failed);
        assertCondition($evalOto['warning'] === null, "M={$m}: No warning message on adequate data", $passed, $failed);
    }

    // B. Mode Manual: Uji pemilihan manual alpha 0.4
    $evalManual = $service->evaluateAllAlphas($subset, 2026, 'manual', 0.4);
    assertCondition($evalManual['mode'] === 'manual', "M={$m}: Mode manual active", $passed, $failed);
    assertCondition($evalManual['selected_alpha'] === 0.4, "M={$m}: Selected alpha is 0.4", $passed, $failed);
    assertCondition($evalManual['sumber_alpha'] === 'manual', "M={$m}: Sumber alpha is 'manual'", $passed, $failed);
    assertCondition(isset($evalManual['best_alpha']), "M={$m}: Rekomendasi otomatis tetap tersedia sebagai pembanding", $passed, $failed);

    // C. Uji 9 Kandidat Alpha
    foreach ([0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9] as $alphaVal) {
        $key = number_format($alphaVal, 1);
        $cand = $evalOto['candidates'][$key];
        assertCondition(isset($cand['next_forecast']) && $cand['next_forecast'] > 0, "M={$m}, α={$key}: Ramalan target valid ({$cand['next_forecast']})", $passed, $failed);
        assertCondition(isset($cand['metrics']['mad']), "M={$m}, α={$key}: Metrik MAD terhitung ({$cand['metrics']['mad']})", $passed, $failed);
        assertCondition(isset($cand['metrics']['mse']), "M={$m}, α={$key}: Metrik MSE terhitung ({$cand['metrics']['mse']})", $passed, $failed);
    }
    echo "\n";
}

// 2. PENGUJIAN SKENARIO KHUSUS
echo "--- Skenario Khusus & Edge Cases ---\n";

// Skenario: Bulan tanpa transaksi di tengah (nilai 0)
$dataWithZero = [1 => 40.0, 2 => 0.0, 3 => 35.0, 4 => 0.0, 5 => 45.0];
$resZero = $service->calculateSesForAlpha($dataWithZero, 0.3, 2026);
assertCondition(count($resZero['peramalan_data']) === 5, 'Bulan tanpa transaksi tetap dihitung lengkap 5 periode', $passed, $failed);
assertCondition($resZero['peramalan_data'][1]['ape'] === null, 'Periode dengan aktual nol: APE bernilai null (cegah bagi 0)', $passed, $failed);
assertCondition($resZero['peramalan_data'][3]['ape'] === null, 'Periode 4 aktual nol: APE bernilai null', $passed, $failed);
assertCondition($resZero['metrics']['is_mape_valid'] === true, 'MAPE tetap valid jika minimal ada 1 periode aktual positif', $passed, $failed);

// Skenario: Seluruh periode aktual bernilai nol
$allZeros = [1 => 0.0, 2 => 0.0, 3 => 0.0, 4 => 0.0];
$resAllZeros = $service->calculateSesForAlpha($allZeros, 0.2, 2026);
assertCondition($resAllZeros['metrics']['mape'] === null, 'Seluruh aktual nol: MAPE bernilai NULL / N/A (bukan 0%)', $passed, $failed);
assertCondition($resAllZeros['metrics']['is_mape_valid'] === false, 'is_mape_valid is false', $passed, $failed);

// Skenario: Tie-Breaker (MAD sama -> MSE terkecil -> Alpha terkecil)
$constantData = [1 => 50.0, 2 => 50.0, 3 => 50.0, 4 => 50.0, 5 => 50.0, 6 => 50.0];
$resTie = $service->evaluateAllAlphas($constantData, 2026, 'otomatis');
assertCondition($resTie['best_alpha'] === 0.1, 'Tie-breaker memilih alpha terkecil (0.1) jika seluruh MAD dan MSE sama', $passed, $failed);

// Skenario: Pergantian Tahun (Desember -> Januari tahun berikutnya)
$full12Months = [];
for ($i = 1; $i <= 12; $i++) {
    $full12Months[$i] = 60.0;
}
$resYearEnd = $service->calculateSesForAlpha($full12Months, 0.2, 2026);
assertCondition($resYearEnd['next_month_number'] === 1, 'Desember -> Bulan target berikutnya adalah 1 (Januari)', $passed, $failed);
assertCondition($resYearEnd['target_year'] === 2027, 'Desember 2026 -> Tahun target berikutnya adalah 2027', $passed, $failed);
assertCondition($resYearEnd['next_month_name'] === 'Januari 2027', "Nama target adalah 'Januari 2027'", $passed, $failed);

// Skenario: Perubahan Alpha Terhadap Forecast
$dataVar = [1 => 30.0, 2 => 40.0, 3 => 50.0, 4 => 60.0];
$f01 = $service->calculateSesForAlpha($dataVar, 0.1, 2026)['next_forecast'];
$f09 = $service->calculateSesForAlpha($dataVar, 0.9, 2026)['next_forecast'];
assertCondition($f01 != $f09, "Perubahan nilai alpha menghasilkan nilai forecast berbeda (α=0.1: {$f01}, α=0.9: {$f09})", $passed, $failed);
assertCondition($f09 > $f01, 'Pada tren naik, alpha tinggi lebih responsif mendekati aktual terbaru ketimbang alpha rendah', $passed, $failed);

echo "\n====================================================================\n";
echo "HASIL AKHIR PENGUJIAN: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
