<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PeramalanSesService
{
    /**
     * Daftar sembilan kandidat nilai alpha standar (0.1 s.d. 0.9).
     *
     * @var array<int, float>
     */
    public const ALPHA_CANDIDATES = [0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9];

    /**
     * Nilai alpha sementara (fallback) ketika data observasi belum memadai untuk evaluasi komparatif (1-2 bulan).
     */
    public const DEFAULT_FALLBACK_ALPHA = 0.2;

    /**
     * Nama bulan dalam bahasa Indonesia.
     *
     * @var array<int, string>
     */
    public const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Mengambil permintaan aktual bulanan untuk produk dan tahun tertentu
     * dari transaksi Barang Keluar (penjualan) yang berstatus confirmed.
     *
     * @return array{
     *     monthly_actual: array<int, float>,
     *     total_transactions: int,
     *     positive_months_count: int,
     *     max_month: int
     * }
     */
    public function getMonthlyDemandData(int $barangId, int $tahun): array
    {
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "CAST(strftime('%m', barang_keluar.tanggal_keluar) AS INTEGER)"
            : 'MONTH(barang_keluar.tanggal_keluar)';

        $rows = DB::table('detail_barang_keluar')
            ->join('barang_keluar', 'detail_barang_keluar.barang_keluar_id', '=', 'barang_keluar.id')
            ->where('detail_barang_keluar.barang_id', $barangId)
            ->whereYear('barang_keluar.tanggal_keluar', $tahun)
            ->where('barang_keluar.status', 'confirmed')
            ->selectRaw("{$monthExpr} as bulan, SUM(detail_barang_keluar.jumlah) as total, COUNT(detail_barang_keluar.id) as trx_count")
            ->groupByRaw($monthExpr)
            ->get();

        $monthlyActual = [];
        $totalTransactions = 0;
        $maxMonth = 0;

        foreach ($rows as $row) {
            $m = (int) $row->bulan;
            $val = (float) $row->total;
            $monthlyActual[$m] = $val;
            $totalTransactions += (int) $row->trx_count;
            if ($m > $maxMonth) {
                $maxMonth = $m;
            }
        }

        $positiveMonthsCount = count(array_filter($monthlyActual, fn ($v) => $v > 0));

        return [
            'monthly_actual' => $monthlyActual,
            'total_transactions' => $totalTransactions,
            'positive_months_count' => $positiveMonthsCount,
            'max_month' => $maxMonth,
        ];
    }

    /**
     * Backward-compatible helper untuk mengambil permintaan aktual bulanan (array bulan => total).
     *
     * @return array<int, float>
     */
    public function getMonthlyActualDemand(int $barangId, int $tahun): array
    {
        return $this->getMonthlyDemandData($barangId, $tahun)['monthly_actual'];
    }

    /**
     * Menghitung Single Exponential Smoothing (SES) untuk satu nilai alpha tertentu
     * dengan metode inisialisasi F_1 = A_1 (sehingga F_2 = A_1).
     *
     * Rumus: F(t+1) = alpha * A(t) + (1 - alpha) * F(t)
     *
     * @param  array<int, float>  $monthlyActual  Array bulan => permintaan aktual
     * @param  float  $alpha  Konstanta pemulusan (0.1 s.d. 0.9)
     * @param  int  $tahun  Tahun analisis
     * @param  int  $obsMonths  Batas jumlah bulan observasi deret waktu (default: 0 = otomatis dari max bulan)
     * @return array<string, mixed>
     */
    public function calculateSesForAlpha(array $monthlyActual, float $alpha, int $tahun, int $obsMonths = 0): array
    {
        $recordedMonths = array_keys($monthlyActual);

        if (empty($recordedMonths) && $obsMonths <= 0) {
            return [
                'alpha' => $alpha,
                'has_data' => false,
                'peramalan_data' => [],
                'metrics' => [
                    'mad' => 0.0,
                    'mse' => 0.0,
                    'mape' => null,
                    'eval_count' => 0,
                    'mape_count' => 0,
                    'is_mape_valid' => false,
                ],
                'next_forecast' => 0.0,
                'next_month_number' => 1,
                'next_month_name' => self::MONTH_NAMES[1],
                'target_year' => $tahun,
                'last_actual' => 0.0,
                'max_month' => 0,
                'obs_months' => 0,
            ];
        }

        $maxMonth = $obsMonths > 0 ? $obsMonths : (int) max($recordedMonths);

        $peramalanData = [];
        $totalMad = 0.0;
        $totalMse = 0.0;
        $totalApe = 0.0;
        $evalCount = 0;
        $mapeCount = 0;
        $prevActual = 0.0;
        $prevForecast = 0.0;

        for ($m = 1; $m <= $maxMonth; $m++) {
            $actual = $monthlyActual[$m] ?? 0.0;

            if ($m === 1) {
                // Inisialisasi: Ramalan awal periode pertama = aktual periode pertama (F_1 = A_1)
                $forecast = $actual;
                $error = 0.0;
                $absError = 0.0;
                $squaredError = 0.0;
                $ape = null;
            } else {
                // F_t = alpha * A_(t-1) + (1 - alpha) * F_(t-1)
                $forecast = ($alpha * $prevActual) + ((1.0 - $alpha) * $prevForecast);
                $error = $actual - $forecast;
                $absError = abs($error);
                $squaredError = pow($error, 2);

                // Evaluasi MAPE: Pencegahan pembagian dengan nol
                // Hanya dihitung bila actual > 0
                if ($actual > 0) {
                    $ape = ($absError / $actual) * 100.0;
                    $totalApe += $ape;
                    $mapeCount++;
                } else {
                    $ape = null;
                }

                $totalMad += $absError;
                $totalMse += $squaredError;
                $evalCount++;
            }

            $peramalanData[] = [
                'bulan' => $m,
                'nama_bulan' => self::MONTH_NAMES[$m] ?? "Bulan {$m}",
                'aktual' => round($actual, 2),
                'peramalan' => round($forecast, 2),
                'error' => round($error, 2),
                'abs_error' => round($absError, 2),
                'squared_error' => round($squaredError, 2),
                'ape' => $ape !== null ? round($ape, 2) : null,
                'status' => isset($monthlyActual[$m]) ? ($actual > 0 ? 'Permintaan Positif' : 'Nihil (0 unit)') : 'Nihil Transaksi',
            ];

            $prevActual = $actual;
            $prevForecast = $forecast;
        }

        // Ramalan periode berikutnya F_(t+1)
        $nextForecast = ($alpha * $prevActual) + ((1.0 - $alpha) * $prevForecast);

        // Penanganan pergantian tahun (Desember ke Januari tahun berikutnya)
        if ($maxMonth < 12) {
            $nextMonthNumber = $maxMonth + 1;
            $targetYear = $tahun;
            $nextMonthName = self::MONTH_NAMES[$nextMonthNumber];
        } else {
            $nextMonthNumber = 1;
            $targetYear = $tahun + 1;
            $nextMonthName = self::MONTH_NAMES[1].' '.$targetYear;
        }

        $mad = $evalCount > 0 ? round($totalMad / $evalCount, 4) : 0.0;
        $mse = $evalCount > 0 ? round($totalMse / $evalCount, 4) : 0.0;
        $mape = $mapeCount > 0 ? round($totalApe / $mapeCount, 4) : null;

        return [
            'alpha' => $alpha,
            'has_data' => true,
            'peramalan_data' => $peramalanData,
            'metrics' => [
                'mad' => $mad,
                'mse' => $mse,
                'mape' => $mape,
                'eval_count' => $evalCount,
                'mape_count' => $mapeCount,
                'is_mape_valid' => $mapeCount > 0,
            ],
            'next_forecast' => round($nextForecast, 2),
            'next_month_number' => $nextMonthNumber,
            'next_month_name' => $nextMonthName,
            'target_year' => $targetYear,
            'last_actual' => round($prevActual, 2),
            'max_month' => $maxMonth,
            'obs_months' => $maxMonth,
        ];
    }

    /**
     * Mengevaluasi 9 kandidat alpha (0.1 s.d. 0.9) pada deret historis yang sama,
     * mengklasifikasikan tingkatan kecukupan data (1 bulan, 2 bulan, 3-5 bulan, 6-12 bulan),
     * dan menentukan alpha optimal / sementara secara akademis dan matematis.
     *
     * Aturan Pemilihan Alpha Otomatis:
     * 1. 1 Bulan: Inisialisasi awal F_2 = A_1. Tidak ada periode evaluasi error (n=0).
     *    Menggunakan alpha sementara (fallback: 0.2).
     * 2. 2 Bulan: Inisialisasi F_2 = A_1 menghasilkan nilai ramalan dan error periode ke-2
     *    yang identik untuk seluruh alpha. Belum memadai untuk komparasi optimasi.
     *    Menggunakan alpha sementara (fallback: 0.2).
     * 3. 3-5 Bulan: Kandidat menghasilkan ramalan berbeda mulai periode ke-3.
     *    Dapat merekomendasikan alpha dengan MAD terkecil sebagai evaluasi awal (preliminary).
     * 4. 6-12 Bulan: Data memadai. Memilih alpha dengan MAD terkecil.
     *    Tie-breaker 1: MSE terkecil bila MAD sama.
     *    Tie-breaker 2: Alpha terkecil bila MAD dan MSE sama.
     *
     * @param  array<int, float>  $monthlyActual
     * @param  string  $mode  'otomatis' atau 'manual'
     * @param  float|null  $manualAlpha  Alpha pilihan manual jika mode === 'manual'
     * @param  int  $obsMonths  Jumlah bulan observasi eksplisit (opsional)
     * @return array<string, mixed>
     */
    public function evaluateAllAlphas(
        array $monthlyActual,
        int $tahun,
        string $mode = 'otomatis',
        ?float $manualAlpha = null,
        int $obsMonths = 0
    ): array {
        $recordedMonths = array_keys($monthlyActual);

        if (empty($recordedMonths) && $obsMonths <= 0) {
            return [
                'has_data' => false,
                'candidates' => [],
                'best_alpha' => self::DEFAULT_FALLBACK_ALPHA,
                'selected_alpha' => self::DEFAULT_FALLBACK_ALPHA,
                'active_result' => null,
                'sumber_alpha' => 'sementara',
                'status_kecukupan' => 'tidak_ada_data',
                'status_label' => 'Belum Ada Data Historis',
                'tier' => 0,
                'bulan_observasi' => 0,
                'periode_evaluasi' => 0,
                'warning' => 'Belum ada data transaksi pengeluaran barang tercatat pada tahun ini.',
                'reason' => 'Belum ada data pengeluaran penjualan yang tercatat untuk produk ini pada tahun analisis.',
                'can_evaluate' => false,
                'is_optimal' => false,
            ];
        }

        $effectiveObsMonths = $obsMonths > 0 ? $obsMonths : (int) max($recordedMonths);

        // 1. Hitung seluruh 9 kandidat alpha pada dataset deret waktu yang identik
        $candidates = [];
        foreach (self::ALPHA_CANDIDATES as $alpha) {
            $result = $this->calculateSesForAlpha($monthlyActual, $alpha, $tahun, $effectiveObsMonths);
            $key = number_format($alpha, 1);
            $candidates[$key] = $result;
        }

        $firstCandidate = reset($candidates);
        $evalCount = $firstCandidate['metrics']['eval_count'] ?? 0;

        // 2. Tentukan status kecukupan data & rekomendasi otomatis
        $warning = null;
        $isOptimal = false;
        $tier = 0;

        if ($effectiveObsMonths === 1 || $evalCount === 0) {
            // Tier 1: 1 bulan observasi
            $tier = 1;
            $bestAlpha = self::DEFAULT_FALLBACK_ALPHA;
            $sumberAlphaOtomatis = 'sementara';
            $statusKecukupan = '1_bulan_terbatas';
            $statusLabel = 'Data Sangat Terbatas (1 Bulan Observasi)';
            $canEvaluate = false;
            $isOptimal = false;
            $warning = 'Data historis baru mencakup 1 bulan (inisialisasi F₂ = A₁). Belum tersedia periode evaluasi akurasi error (n = 0). Mode Otomatis menerapkan alpha sementara (α = 0.2) sebagai acuan operasional dan bukan hasil optimasi matematis.';
            $reasonOtomatis = sprintf(
                'Alpha %.1f diterapkan sebagai alpha sementara (fallback) karena data historis baru mencakup 1 periode sehingga evaluasi komparatif akurasi (MAD/MSE/MAPE) belum dapat dihitung.',
                $bestAlpha
            );
        } elseif ($effectiveObsMonths === 2 || $evalCount === 1) {
            // Tier 2: 2 bulan observasi
            // Pada inisialisasi F_2 = A_1, F_2 identik untuk seluruh alpha sehingga e_2 = A_2 - A_1 sama untuk semua kandidat
            $tier = 2;
            $bestAlpha = self::DEFAULT_FALLBACK_ALPHA;
            $sumberAlphaOtomatis = 'sementara';
            $statusKecukupan = '2_bulan_terbatas';
            $statusLabel = 'Data Terbatas (2 Bulan Observasi - Evaluasi Identik)';
            $canEvaluate = false;
            $isOptimal = false;
            $warning = 'Data historis mencakup 2 bulan. Berdasarkan metode inisialisasi F₂ = A₁, nilai ramalan periode ke-2 sama untuk seluruh alpha sehingga deviasi MAD bernilai identik untuk semua kandidat. Mode Otomatis menerapkan alpha sementara (α = 0.2).';
            $reasonOtomatis = sprintf(
                'Alpha %.1f diterapkan sebagai alpha sementara. Pada 2 bulan observasi, seluruh 9 kandidat alpha menghasilkan nilai MAD yang sama (%.2f unit) karena inisialisasi awal F₂ = A₁.',
                $bestAlpha,
                $firstCandidate['metrics']['mad']
            );
        } else {
            // Tier 3 & Tier 4: >= 3 bulan observasi (kandidat menghasilkan error berbeda)
            $canEvaluate = true;

            // Pengurutan untuk menentukan alpha terbaik:
            // 1. Kriteria Utama: MAD terkecil
            // 2. Kriteria Pemecah Seri 1: MSE terkecil
            // 3. Kriteria Pemecah Seri 2: Alpha terkecil
            $sorted = $candidates;
            uasort($sorted, function (array $a, array $b): int {
                $madA = (float) $a['metrics']['mad'];
                $madB = (float) $b['metrics']['mad'];

                if (abs($madA - $madB) > 0.00001) {
                    return $madA <=> $madB;
                }

                $mseA = (float) $a['metrics']['mse'];
                $mseB = (float) $b['metrics']['mse'];

                if (abs($mseA - $mseB) > 0.00001) {
                    return $mseA <=> $mseB;
                }

                return $a['alpha'] <=> $b['alpha'];
            });

            $bestCandidate = reset($sorted);
            $bestAlpha = (float) $bestCandidate['alpha'];
            $bestMad = $bestCandidate['metrics']['mad'];
            $bestMse = $bestCandidate['metrics']['mse'];
            $bestMape = $bestCandidate['metrics']['mape'] !== null ? number_format($bestCandidate['metrics']['mape'], 2).'%' : 'N/A';

            if ($effectiveObsMonths >= 3 && $effectiveObsMonths <= 5) {
                // Tier 3: 3-5 bulan observasi (evaluasi awal)
                $tier = 3;
                $sumberAlphaOtomatis = 'optimasi_awal';
                $statusKecukupan = '3_5_bulan_awal';
                $statusLabel = "Evaluasi Awal ({$effectiveObsMonths} Bulan Observasi, {$evalCount} Periode Evaluasi)";
                $isOptimal = true;
                $warning = "Evaluasi awal ({$effectiveObsMonths} bulan observasi). Rekomendasi alpha didasarkan pada deviasi MAD terkecil pada periode terbatas. Hasil optimasi masih bersifat sementara seiring penambahan data transaksi.";
                $reasonOtomatis = sprintf(
                    'Alpha %.1f terpilih sebagai rekomendasi awal karena menghasilkan deviasi MAD terkecil (%.2f unit) dan MSE (%.2f) dari %d periode evaluasi.',
                    $bestAlpha,
                    $bestMad,
                    $bestMse,
                    $evalCount
                );
            } else {
                // Tier 4: 6-12 bulan observasi (data memadai)
                $tier = 4;
                $sumberAlphaOtomatis = 'optimasi';
                $statusKecukupan = '6_12_bulan_memadai';
                $statusLabel = "Data Memadai ({$effectiveObsMonths} Bulan Observasi, {$evalCount} Periode Evaluasi)";
                $isOptimal = true;
                $warning = null;
                $reasonOtomatis = sprintf(
                    'Alpha %.1f terpilih secara optimal oleh sistem karena menghasilkan deviasi absolut terkecil (MAD: %.2f unit, MSE: %.2f) dengan akurasi model MAPE: %s dari %d bulan observasi (%d periode evaluasi).',
                    $bestAlpha,
                    $bestMad,
                    $bestMse,
                    $bestMape,
                    $effectiveObsMonths,
                    $evalCount
                );
            }
        }

        // 3. Tentukan alpha aktif berdasarkan Mode (Otomatis vs Manual)
        if ($mode === 'manual' && $manualAlpha !== null) {
            $selectedAlpha = round($manualAlpha, 1);
            $selectedKey = number_format($selectedAlpha, 1);
            $activeResult = $candidates[$selectedKey]
                ?? $this->calculateSesForAlpha($monthlyActual, $selectedAlpha, $tahun, $effectiveObsMonths);
            $sumberAlpha = 'manual';
            $reason = sprintf(
                'Peramalan menggunakan Alpha %.1f (Pilihan Manual Pengguna). Sebagai perbandingan, rekomendasi otomatis sistem adalah Alpha %.1f.',
                $selectedAlpha,
                $bestAlpha
            );
        } else {
            $mode = 'otomatis';
            $selectedAlpha = $bestAlpha;
            $selectedKey = number_format($selectedAlpha, 1);
            $activeResult = $candidates[$selectedKey] ?? $firstCandidate;
            $sumberAlpha = $sumberAlphaOtomatis;
            $reason = $reasonOtomatis;
        }

        return [
            'has_data' => true,
            'candidates' => $candidates,
            'best_alpha' => $bestAlpha,
            'selected_alpha' => $selectedAlpha,
            'active_result' => $activeResult,
            'mode' => $mode,
            'sumber_alpha' => $sumberAlpha,
            'sumber_alpha_otomatis' => $sumberAlphaOtomatis,
            'status_kecukupan' => $statusKecukupan,
            'status_label' => $statusLabel,
            'tier' => $tier,
            'bulan_observasi' => $effectiveObsMonths,
            'periode_evaluasi' => $evalCount,
            'warning' => $warning,
            'reason' => $reason,
            'reason_otomatis' => $reasonOtomatis,
            'can_evaluate' => $canEvaluate,
            'is_optimal' => $isOptimal,
        ];
    }
}
