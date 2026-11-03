<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\PengendalianPersediaan;
use App\Models\Peramalan;
use App\Services\NotifikasiStokService;
use App\Services\PeramalanSesService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengendalianPersediaanController extends Controller
{
    public function index(Request $request)
    {
        // Hanya menampilkan barang aktif yang hasil peramalan SES-nya sudah pernah disimpan ke basis data
        $barangList = Barang::with(['jenisBarang', 'pengendalianPersediaan' => fn ($q) => $q->latest()])
            ->where('is_active', true)
            ->whereHas('peramalan', fn ($q) => $q->where('is_forecast', true))
            ->orderBy('nama_barang')
            ->get();

        $selectedBarangId = $request->barang_id;
        if (! $selectedBarangId || ! $barangList->contains('id', (int) $selectedBarangId)) {
            $selectedBarangId = $barangList->first()?->id ?? null;
        }

        $selectedBarang = null;
        $calculation = null;

        if ($selectedBarangId) {
            $selectedBarang = Barang::find($selectedBarangId);

            // 1. Service Level & Z-Score
            $serviceLevel = (float) ($request->service_level ?? 95);
            $zScoreMap = [
                90 => 1.28,
                95 => 1.65,
                97.5 => 1.96,
                98 => 2.05,
                99 => 2.33,
            ];
            $zScore = $zScoreMap[(string) $serviceLevel] ?? 1.65;

            // 2. Lead Time (hari)
            $leadTime = (int) ($request->lead_time ?? ($selectedBarang->lead_time ?: 10));

            // Target peramalan SES untuk perencanaan persediaan
            if ($request->filled('tahun') && $request->filled('bulan')) {
                $tahunTarget = (int) $request->tahun;
                $bulanTarget = (int) $request->bulan;
            } else {
                $latestForecast = Peramalan::where('barang_id', $selectedBarang->id)
                    ->where('is_forecast', true)
                    ->orderByDesc('tahun')
                    ->orderByDesc('bulan')
                    ->orderByDesc('id')
                    ->first();

                if ($latestForecast) {
                    $tahunTarget = (int) $latestForecast->tahun;
                    $bulanTarget = (int) $latestForecast->bulan;
                } else {
                    $tahunTarget = (int) now()->year;
                    $bulanTarget = (int) now()->month;
                }
            }

            $namaBulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $namaBulanTarget = ($bulanTarget >= 1 && $bulanTarget <= 12) ? $namaBulan[$bulanTarget] : "Bulan {$bulanTarget}";

            // Ambil seluruh konfigurasi alpha yang sudah tersimpan untuk periode target ini
            $savedForecasts = Peramalan::where('barang_id', $selectedBarang->id)
                ->where('tahun', $tahunTarget)
                ->where('bulan', $bulanTarget)
                ->where('is_forecast', true)
                ->get()
                ->keyBy(fn ($item) => number_format((float) $item->alpha, 2));

            // Bangun daftar opsi alpha untuk dropdown antarmuka
            $standardAlphas = ['0.10', '0.20', '0.30', '0.40', '0.50', '0.60', '0.70', '0.80', '0.90'];
            $allAlphaKeys = array_unique(array_merge(array_keys($savedForecasts->toArray()), $standardAlphas));
            sort($allAlphaKeys);

            $availableAlphas = [];
            foreach ($allAlphaKeys as $aKey) {
                $aFloat = (float) $aKey;
                if (isset($savedForecasts[$aKey])) {
                    $savedItem = $savedForecasts[$aKey];
                    $fVal = (float) $savedItem->nilai_peramalan;
                    $isRec = str_contains($savedItem->keterangan ?? '', 'Optimal')
                        || str_contains($savedItem->keterangan ?? '', 'Rekomendasi')
                        || ($savedItem->mode === 'otomatis' && ($savedItem->sumber_alpha === 'optimasi' || $savedItem->sumber_alpha === 'optimasi_awal'));
                    $availableAlphas[] = [
                        'value' => $aFloat,
                        'formatted' => $aKey,
                        'forecast' => $fVal,
                        'is_saved' => true,
                        'is_recommended' => $isRec,
                        'label' => sprintf('%.2f — Ramalan %.2f %s%s', $aFloat, $fVal, $selectedBarang->satuan, $isRec ? ' ★ (Rekomendasi Sistem)' : ''),
                    ];
                } else {
                    $availableAlphas[] = [
                        'value' => $aFloat,
                        'formatted' => $aKey,
                        'forecast' => 0.0,
                        'is_saved' => false,
                        'is_recommended' => false,
                        'label' => sprintf('%.2f (Belum tersimpan di SES)', $aFloat),
                    ];
                }
            }

            // Tentukan alpha yang aktif: prioritas request -> rekomendasi sistem tersimpan -> 0.20 -> tersimpan pertama -> 0.20
            if ($request->filled('alpha')) {
                $alphaTarget = (float) $request->alpha;
            } else {
                $recommendedSaved = $savedForecasts->first(function ($item) {
                    return str_contains($item->keterangan ?? '', 'Optimal')
                        || str_contains($item->keterangan ?? '', 'Rekomendasi')
                        || ($item->mode === 'otomatis' && ($item->sumber_alpha === 'optimasi' || $item->sumber_alpha === 'optimasi_awal'));
                });
                if ($recommendedSaved) {
                    $alphaTarget = (float) $recommendedSaved->alpha;
                } elseif (isset($savedForecasts['0.20'])) {
                    $alphaTarget = 0.20;
                } elseif ($savedForecasts->isNotEmpty()) {
                    $alphaTarget = (float) $savedForecasts->keys()->first();
                } else {
                    $alphaTarget = 0.20;
                }
            }

            // 3. INTEGRASI SES: Ambil ramalan SES produk ini berdasarkan periode target dan alpha terpilih
            $sesInfo = $this->getSesMonthlyForecast($selectedBarang, $tahunTarget, $bulanTarget, $alphaTarget);
            $sesMonthlyForecast = $sesInfo['forecast'];
            $sesSourceDesc = $sesInfo['source'];
            $sesIsAvailable = $sesInfo['is_available'];

            $autoDailyDemand = $sesIsAvailable
                ? round($sesMonthlyForecast / 30, 5)
                : 0.0;

            // Mode penentuan permintaan harian: 'otomatis' (default dari SES) atau 'manual'
            $modeDemand = $request->input('mode_demand', 'otomatis');

            if ($modeDemand === 'manual' && $request->filled('permintaan_harian')) {
                $inputDemand = (float) $request->permintaan_harian;
                if ($inputDemand > 0) {
                    $dailyDemand = $inputDemand;
                    $demandSource = "Input Manual Pengguna ({$dailyDemand} {$selectedBarang->satuan}/hari)";
                } else {
                    $dailyDemand = $autoDailyDemand;
                    $demandSource = $sesIsAvailable
                        ? "Terintegrasi otomatis dari {$sesSourceDesc} ({$sesMonthlyForecast} {$selectedBarang->satuan} / 30 hari = {$dailyDemand})"
                        : $sesSourceDesc;
                }
            } else {
                // Mode Otomatis (Default): Selalu sinkron dan dihitung ulang langsung dari ramalan SES untuk alpha terpilih
                $dailyDemand = $autoDailyDemand;
                $demandSource = $sesIsAvailable
                    ? "Terintegrasi otomatis dari {$sesSourceDesc} ({$sesMonthlyForecast} {$selectedBarang->satuan} / 30 hari = {$dailyDemand})"
                    : $sesSourceDesc;
            }

            // 4. STANDAR DEVIASI HARIAN (σ_d): Dihitung dari variasi historis data permintaan riil
            $stdDevInfo = $this->calculateDailyStdDev($selectedBarangId, $selectedBarang, $request, $tahunTarget, $bulanTarget);
            $autoStdDev = $stdDevInfo['std_dev'];

            if ($request->filled('standar_deviasi')) {
                $inputStdDev = (float) $request->standar_deviasi;
                if ($inputStdDev <= 0 && $autoStdDev > 0) {
                    $stdDev = $autoStdDev;
                    $stdDevSource = $stdDevInfo['source'];
                } else {
                    $stdDev = $inputStdDev;
                    $stdDevSource = (abs($stdDev - $autoStdDev) < 0.01)
                        ? $stdDevInfo['source']
                        : "Parameter Diterapkan Pengguna (&sigma; = {$stdDev})";
                }
            } else {
                $stdDev = $autoStdDev;
                $stdDevSource = $stdDevInfo['source'];
            }

            // 5. PERHITUNGAN SAFETY STOCK (SS) dengan Pembulatan ke Atas (Ceil)
            // SS = ceil(Z * stdDev * sqrt(L))
            $safetyStockRaw = $zScore * $stdDev * sqrt($leadTime);
            $safetyStock = (int) ceil($safetyStockRaw); // Pembulatan ke atas untuk botol utuh

            // 6. PERHITUNGAN REORDER POINT (ROP) dengan Pembulatan ke Atas (Ceil)
            // ROP = ceil((d * L) + SS_utuh)
            $leadTimeDemand = $dailyDemand * $leadTime;
            $reorderPointRaw = $leadTimeDemand + $safetyStock;
            $reorderPoint = (int) ceil($reorderPointRaw); // Bilangan bulat utuh

            // 7. Status Evaluasi Persediaan Berdasarkan Aturan 4 Tingkat:
            // HABIS (Stok = 0) > KRITIS (0 < Stok <= SS) > MENIPIS (SS < Stok <= ROP) > AMAN (Stok > ROP)
            $currentStock = (int) $selectedBarang->stok;
            $statusStok = NotifikasiStokService::hitungStatus($currentStock, (float) $safetyStock, (float) $reorderPoint);

            $calculation = [
                'service_level' => $serviceLevel,
                'z_score' => $zScore,
                'lead_time' => $leadTime,
                'tahun_target' => $tahunTarget,
                'bulan_target' => $bulanTarget,
                'nama_bulan_target' => $namaBulanTarget,
                'alpha_target' => $alphaTarget,
                'available_alphas' => $availableAlphas,
                'ses_is_available' => $sesIsAvailable,
                'ses_monthly_forecast' => $sesMonthlyForecast,
                'ses_source_desc' => $sesSourceDesc,
                'auto_daily_demand' => $autoDailyDemand,
                'mode_demand' => $modeDemand,
                'permintaan_harian' => $dailyDemand,
                'demand_source' => $demandSource,
                'auto_std_dev' => $autoStdDev,
                'standar_deviasi' => $stdDev,
                'std_dev_source' => $stdDevSource,
                'lead_time_demand' => round($leadTimeDemand, 4),
                'safety_stock_raw' => round($safetyStockRaw, 3),
                'safety_stock' => $safetyStock,
                'reorder_point_raw' => round($reorderPointRaw, 3),
                'reorder_point' => $reorderPoint,
                'current_stock' => $currentStock,
                'status_stok' => $statusStok,
            ];
        }

        // Histori perhitungan
        $historyList = PengendalianPersediaan::with('barang', 'pengguna')
            ->latest()
            ->paginate(15);

        return view('pengendalian-persediaan.index', compact(
            'barangList', 'selectedBarang', 'selectedBarangId', 'calculation', 'historyList'
        ));
    }

    public function store(Request $request, NotifikasiStokService $notifikasiService)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barang,id',
            'tahun' => 'nullable|integer',
            'bulan' => 'nullable|integer|between:1,12',
            'alpha' => 'nullable|numeric|between:0.01,0.99',
            'service_level' => 'required|numeric',
            'z_score' => 'required|numeric',
            'lead_time' => 'required|integer|min:1',
            'permintaan_harian' => 'required|numeric|gt:0',
            'standar_deviasi' => 'required|numeric|gt:0',
            'safety_stock' => 'required|numeric|min:0',
            'reorder_point' => 'required|numeric|min:0',
            'stok_saat_ini' => 'required|integer',
            'status_stok' => 'required|in:aman,warning,kritis,habis,menipis',
            'keterangan' => 'nullable|max:255',
        ], [
            'permintaan_harian.gt' => 'Penyimpanan ditolak: Permintaan harian harus lebih besar dari 0. Perhitungan tidak valid jika ramalan SES belum tersedia.',
            'standar_deviasi.gt' => 'Penyimpanan ditolak: Standar deviasi harian harus lebih besar dari 0.',
        ]);

        $barang = Barang::findOrFail($validated['barang_id']);

        $tahunTarget = (int) ($request->tahun ?? now()->year);
        $bulanTarget = (int) ($request->bulan ?? 7);
        $alpha = (float) ($request->alpha ?? 0.2);

        // Validasi Backend: Pastikan ramalan SES untuk target ini benar-benar tersedia di database
        $sesInfo = $this->getSesMonthlyForecast($barang, $tahunTarget, $bulanTarget, $alpha);
        if (! $sesInfo['is_available'] && (float) $validated['permintaan_harian'] <= 0) {
            return redirect()->back()->with('error', "Penyimpanan ditolak oleh sistem: Ramalan SES untuk periode target {$bulanTarget}/{$tahunTarget} (alpha {$alpha}) belum tersedia di basis data.");
        }

        // Pastikan Safety Stock dan ROP disimpan sebagai integer bulat (ceil)
        $safetyStockInt = intval(ceil((float) $validated['safety_stock']));
        $reorderPointInt = intval(ceil((float) $validated['reorder_point']));

        // Tentukan status stok aktual secara deterministik berdasarkan SS & ROP
        $statusStokPersediaan = NotifikasiStokService::hitungStatus((int) $validated['stok_saat_ini'], (float) $safetyStockInt, (float) $reorderPointInt);

        $ket = $validated['keterangan']
            ?? sprintf('Integrasi SES Target: %02d/%d, α = %.2f (F_t+1 = %.2f %s)', $bulanTarget, $tahunTarget, $alpha, $sesInfo['forecast'], $barang->satuan);

        PengendalianPersediaan::create([
            'barang_id' => $barang->id,
            'pengguna_id' => auth()->id(),
            'tahun' => $tahunTarget,
            'bulan' => $bulanTarget,
            'service_level' => $validated['service_level'],
            'z_score' => $validated['z_score'],
            'lead_time' => $validated['lead_time'],
            'permintaan_harian' => round((float) $validated['permintaan_harian'], 5),
            'standar_deviasi' => round((float) $validated['standar_deviasi'], 4),
            'safety_stock' => $safetyStockInt,
            'reorder_point' => $reorderPointInt,
            'stok_saat_ini' => $validated['stok_saat_ini'],
            'status_stok' => $statusStokPersediaan,
            'keterangan' => $ket,
        ]);

        // Evaluasi notifikasi stok dengan ROP terbaru
        $notifikasiService->evaluasiStok($barang->id);

        return redirect()->back()->with('success', "Parameter Safety Stock ({$safetyStockInt} {$barang->satuan}) dan ROP ({$reorderPointInt} {$barang->satuan}) untuk {$barang->nama_barang} (Periode Target {$bulanTarget}/{$tahunTarget}) berhasil disimpan!");
    }

    /**
     * Mengambil ramalan SES berdasarkan produk, tahun target,
     * dan alpha yang digunakan pada peramalan.
     *
     * Kolom bulan pada tabel peramalan menyimpan BULAN TARGET.
     */
    private function getSesMonthlyForecast(
        Barang $barang,
        int $tahunTarget,
        int $bulanTarget,
        float $alpha
    ): array {
        $saved = Peramalan::where('barang_id', $barang->id)
            ->where('tahun', $tahunTarget)
            ->where('bulan', $bulanTarget)
            ->where(function ($q) use ($alpha) {
                $q->where('alpha', $alpha)
                    ->orWhereRaw('ABS(alpha - ?) < 0.001', [$alpha]);
            })
            ->where('is_forecast', true)
            ->latest('id')
            ->first();

        if ($saved !== null) {
            return [
                'forecast' => (float) $saved->nilai_peramalan,
                'source' => sprintf(
                    'Ramalan SES tersimpan untuk %02d/%d, alpha %.2f',
                    $bulanTarget,
                    $tahunTarget,
                    $alpha
                ),
                'is_available' => true,
            ];
        }

        // Fallback: Jika belum disimpan manual, lakukan kalkulasi SES otomatis on-the-fly dari data penjualan riil
        try {
            $sesService = app(PeramalanSesService::class);
            $monthlyActual = $sesService->getMonthlyActualDemand($barang->id, $tahunTarget);
            if (! empty($monthlyActual)) {
                $computed = $sesService->calculateSesForAlpha($monthlyActual, $alpha, $tahunTarget);
                if (($computed['has_data'] ?? false) && (float) ($computed['next_forecast'] ?? 0) > 0) {
                    return [
                        'forecast' => (float) $computed['next_forecast'],
                        'source' => sprintf(
                            'Kalkulasi SES otomatis on-the-fly untuk %02d/%d, alpha %.2f',
                            $bulanTarget,
                            $tahunTarget,
                            $alpha
                        ),
                        'is_available' => true,
                    ];
                }
            }
        } catch (\Throwable) {
            // Ignore exception and return fallback below
        }

        return [
            'forecast' => 0.0,
            'source' => sprintf(
                'Ramalan SES belum tersimpan untuk %02d/%d dengan alpha %.2f',
                $bulanTarget,
                $tahunTarget,
                $alpha
            ),
            'is_available' => false,
        ];
    }

    /**
     * Hitung standar deviasi harian (σ_d) murni dari observasi deret waktu harian (Solusi Rekomendasi)
     * Langkah:
     * 1. Tentukan batas akhir observasi historis: hari terakhir bulan sebelum bulan target (T - 1).
     * 2. Ambil seluruh transaksi barang keluar produk terpilih dalam periode observasi hingga batas cutoff.
     * 3. Tentukan rentang tanggal observasi yang jelas.
     * 4. Jumlahkan transaksi pada tanggal yang sama.
     * 5. Lengkapi tanggal tanpa transaksi dengan nilai 0.
     * 6. Hitung standar deviasi sampel (STDEV.S) dari deret harian tersebut.
     * 7. Jika data tidak mencukupi (N < 2), kembalikan status tidak mencukupi tanpa fallback tetap.
     */
    private function calculateDailyStdDev(
        int $barangId,
        Barang $barang,
        ?Request $request = null,
        ?int $tahunTarget = null,
        ?int $bulanTarget = null
    ): array {
        $tahun = $tahunTarget ?? ($request?->filled('tahun') ? (int) $request->tahun : now()->year);
        $bulan = $bulanTarget ?? ($request?->filled('bulan') ? (int) $request->bulan : now()->month);

        // Batas akhir periode pengamatan historis: hari terakhir bulan sebelum bulan target (T - 1)
        $cutoffDate = Carbon::create($tahun, $bulan, 1)->subMonth()->endOfMonth();

        // 1. Ambil transaksi keluar untuk produk ini
        $query = DB::table('detail_barang_keluar')
            ->join('barang_keluar', 'detail_barang_keluar.barang_keluar_id', '=', 'barang_keluar.id')
            ->where('detail_barang_keluar.barang_id', $barangId);

        // Filter rentang tanggal jika dispesifikasikan di request
        if ($request?->filled('tanggal_mulai') && $request?->filled('tanggal_akhir')) {
            $filterStartDate = Carbon::parse($request->tanggal_mulai);
            $filterEndDate = Carbon::parse($request->tanggal_akhir);

            // Batas akhir pengamatan tidak boleh melewati hari terakhir bulan sebelum bulan target
            if ($filterEndDate->gt($cutoffDate)) {
                $filterEndDate = $cutoffDate->copy();
            }

            if ($filterStartDate->gt($filterEndDate)) {
                return [
                    'std_dev' => 0.0,
                    'is_sufficient' => false,
                    'days_count' => 0,
                    'source' => sprintf('Rentang tanggal tidak valid atau melampaui batas periode historis (%s)', $cutoffDate->format('d M Y')),
                ];
            }

            $query->whereDate('barang_keluar.tanggal_keluar', '>=', $filterStartDate->toDateString())
                ->whereDate('barang_keluar.tanggal_keluar', '<=', $filterEndDate->toDateString());
        } else {
            // Ambil transaksi historis hingga batas cutoff (T - 1)
            $query->whereDate('barang_keluar.tanggal_keluar', '<=', $cutoffDate->toDateString());

            // Cek data pada tahun cutoff
            $hasInCutoffYear = (clone $query)->whereYear('barang_keluar.tanggal_keluar', $cutoffDate->year)->exists();
            if ($hasInCutoffYear) {
                $query->whereYear('barang_keluar.tanggal_keluar', $cutoffDate->year);
            }

            $filterStartDate = null;
            $filterEndDate = $cutoffDate->copy();
        }

        $rawDaily = $query->selectRaw('DATE(barang_keluar.tanggal_keluar) as tgl, SUM(detail_barang_keluar.jumlah) as total')
            ->groupByRaw('DATE(barang_keluar.tanggal_keluar)')
            ->orderBy('tgl')
            ->pluck('total', 'tgl')
            ->toArray();

        // Jika tidak ada transaksi sama sekali
        if (empty($rawDaily)) {
            return [
                'std_dev' => 0.0,
                'is_sufficient' => false,
                'days_count' => 0,
                'source' => sprintf('Data transaksi historis belum tersedia hingga %s', $cutoffDate->format('d M Y')),
            ];
        }

        // 2. Tentukan rentang tanggal observasi yang jelas
        $recordedDates = array_keys($rawDaily);
        $minDateStr = min($recordedDates);

        // Jika tidak ada filter tanggal spesifik, gunakan rentang siklus penuh dari awal bulan transaksi pertama hingga cutoff akhir bulan sebelum target
        $startDate = $filterStartDate ?? Carbon::parse($minDateStr)->startOfMonth();
        $endDate = $filterEndDate ?? $cutoffDate->copy();

        // 3 & 4. Agregasi dan lengkapi tanggal tanpa transaksi dengan nilai 0
        $dailySeries = [];
        $curr = $startDate->copy();
        while ($curr->lte($endDate)) {
            $dStr = $curr->format('Y-m-d');
            $dailySeries[$dStr] = isset($rawDaily[$dStr]) ? (float) $rawDaily[$dStr] : 0.0;
            $curr->addDay();
        }

        $n = count($dailySeries);
        if ($n < 2) {
            return [
                'std_dev' => 0.0,
                'is_sufficient' => false,
                'days_count' => $n,
                'source' => "Data observasi harian belum mencukupi (hanya {$n} hari)",
            ];
        }

        // 5. Hitung Standar Deviasi Sampel (STDEV.S)
        $sum = array_sum($dailySeries);
        $mean = $sum / $n;
        $varianceSum = 0.0;
        foreach ($dailySeries as $val) {
            $varianceSum += pow($val - $mean, 2);
        }
        $sampleVariance = $varianceSum / ($n - 1);
        $sampleStdDev = round(sqrt($sampleVariance), 2);

        $startFmt = $startDate->format('d M Y');
        $endFmt = $endDate->format('d M Y');
        $txDaysCount = count($rawDaily);

        return [
            'std_dev' => $sampleStdDev,
            'is_sufficient' => true,
            'days_count' => $n,
            'tx_days_count' => $txDaysCount,
            'total_demand' => $sum,
            'mean_daily' => round($mean, 4),
            'start_date' => $startFmt,
            'end_date' => $endFmt,
            'source' => "Dihitung dari observasi deret harian {$n} hari ({$startFmt} s.d. {$endFmt}), total {$sum} {$barang->satuan}, STDEV.S = {$sampleStdDev}",
        ];
    }
}
