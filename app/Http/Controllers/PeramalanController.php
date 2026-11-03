<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Peramalan;
use App\Services\PeramalanSesService;
use Illuminate\Http\Request;

class PeramalanController extends Controller
{
    public function __construct(
        protected PeramalanSesService $sesService
    ) {}

    public function index(Request $request)
    {
        // Hanya menampilkan barang aktif yang memiliki stok > 0 (stok 0 tidak ditampilkan)
        $barangList = Barang::where('is_active', true)
            ->where('stok', '>', 0)
            ->orderBy('nama_barang')
            ->get();

        $selectedBarangId = $request->barang_id;
        if (! $selectedBarangId || ! $barangList->contains('id', (int) $selectedBarangId)) {
            $selectedBarangId = $barangList->first()?->id ?? null;
        }
        $tahun = (int) ($request->tahun ?? now()->year);
        $mode = $request->input('mode', 'otomatis');

        $selectedBarang = null;
        $peramalanData = [];
        $metrics = ['mad' => 0.0, 'mse' => 0.0, 'mape' => null, 'eval_count' => 0, 'mape_count' => 0, 'is_mape_valid' => false];
        $allAlphaResults = [];
        $bestAlpha = PeramalanSesService::DEFAULT_FALLBACK_ALPHA;
        $bestResult = null;
        $selectionReason = '';
        $reasonOtomatis = '';
        $canEvaluate = false;
        $hasData = false;
        $nextForecast = 0.0;
        $nextMonthNumber = null;
        $nextMonthName = null;
        $targetYear = $tahun;
        $lastActual = 0.0;
        $periodStatusList = [];

        $sumberAlpha = 'sementara';
        $statusKecukupan = 'tidak_ada_data';
        $statusLabel = 'Belum Ada Data Historis';
        $warningMessage = null;
        $bulanObservasi = 0;
        $periodeEvaluasi = 0;
        $totalTransactions = 0;
        $positiveMonthsCount = 0;
        $isOptimal = false;
        $tier = 0;

        if ($selectedBarangId) {
            $selectedBarang = Barang::find($selectedBarangId);

            // 1. Ambil data pengeluaran aktual dari transaksi barang keluar yang berstatus confirmed
            $demandInfo = $this->sesService->getMonthlyDemandData((int) $selectedBarangId, $tahun);
            $monthlyActual = $demandInfo['monthly_actual'];
            $totalTransactions = $demandInfo['total_transactions'];
            $positiveMonthsCount = $demandInfo['positive_months_count'];

            // 2. Evaluasi sembilan kandidat alpha (0.1 s.d. 0.9) pada data aktual yang sama
            $manualAlpha = ($mode === 'manual' && $request->filled('alpha')) ? (float) $request->alpha : null;
            $eval = $this->sesService->evaluateAllAlphas($monthlyActual, $tahun, $mode, $manualAlpha);

            $hasData = $eval['has_data'];
            $allAlphaResults = $eval['candidates'];
            $bestAlpha = $eval['best_alpha'];
            $alpha = $eval['selected_alpha'];
            $activeResult = $eval['active_result'];
            $selectionReason = $eval['reason'];
            $reasonOtomatis = $eval['reason_otomatis'] ?? '';
            $canEvaluate = $eval['can_evaluate'];
            $sumberAlpha = $eval['sumber_alpha'];
            $statusKecukupan = $eval['status_kecukupan'];
            $statusLabel = $eval['status_label'];
            $warningMessage = $eval['warning'];
            $bulanObservasi = $eval['bulan_observasi'];
            $periodeEvaluasi = $eval['periode_evaluasi'];
            $isOptimal = $eval['is_optimal'];
            $tier = $eval['tier'];

            if ($hasData && $activeResult) {
                $peramalanData = $activeResult['peramalan_data'];
                $metrics = $activeResult['metrics'];
                $nextForecast = $activeResult['next_forecast'];
                $nextMonthNumber = $activeResult['next_month_number'];
                $nextMonthName = $activeResult['next_month_name'];
                $targetYear = $activeResult['target_year'];
                $lastActual = $activeResult['last_actual'];
                $maxMonth = $activeResult['max_month'];

                // Bangun status kelengkapan periode 1-12 untuk transparansi pengguna
                $currentMonth = (int) now()->month;
                $currentYear = (int) now()->year;

                for ($m = 1; $m <= 12; $m++) {
                    $monthName = PeramalanSesService::MONTH_NAMES[$m] ?? "Bulan {$m}";

                    if ($m <= $maxMonth) {
                        $periodStatusList[] = [
                            'bulan' => $m,
                            'nama' => $monthName,
                            'aktual' => isset($monthlyActual[$m]) ? number_format($monthlyActual[$m]).' '.$selectedBarang->satuan : '0 '.$selectedBarang->satuan,
                            'kategori' => 'Selesai (Riil)',
                            'badge' => 'badge-success',
                            'desc' => isset($monthlyActual[$m]) ? 'Transaksi riil tercatat' : 'Nihil transaksi (0 unit)',
                        ];
                    } elseif ($m === $nextMonthNumber && $targetYear === $tahun) {
                        $periodStatusList[] = [
                            'bulan' => $m,
                            'nama' => $monthName,
                            'aktual' => '— (Target Ramalan)',
                            'kategori' => 'Target SES (F_{t+1})',
                            'badge' => 'badge-accent',
                            'desc' => 'Hasil ramalan: '.number_format($nextForecast, 2).' '.$selectedBarang->satuan,
                        ];
                    } else {
                        if ($tahun < $currentYear || ($tahun === $currentYear && $m < $currentMonth)) {
                            $desc = 'Periode selesai tanpa transaksi';
                            $kat = 'Selesai (Nihil)';
                            $badge = 'badge-warning';
                        } elseif ($tahun === $currentYear && $m === $currentMonth) {
                            $desc = 'Periode sedang berjalan (belum final)';
                            $kat = 'Sedang Berjalan';
                            $badge = 'badge-info';
                        } else {
                            $desc = 'Periode masa depan (belum berlangsung)';
                            $kat = 'Mendatang';
                            $badge = 'badge-secondary';
                        }

                        $periodStatusList[] = [
                            'bulan' => $m,
                            'nama' => $monthName,
                            'aktual' => '—',
                            'kategori' => $kat,
                            'badge' => $badge,
                            'desc' => $desc,
                        ];
                    }
                }
            } else {
                $nextMonthNumber = 1;
                $nextMonthName = PeramalanSesService::MONTH_NAMES[1];
                $targetYear = $tahun;
            }
        } else {
            $alpha = PeramalanSesService::DEFAULT_FALLBACK_ALPHA;
        }

        // Histori peramalan tersimpan di DB
        $savedForecasts = Peramalan::with('barang', 'pengguna')
            ->latest()
            ->take(10)
            ->get();

        return view('peramalan.index', compact(
            'barangList', 'selectedBarang', 'selectedBarangId', 'alpha', 'tahun', 'mode',
            'peramalanData', 'metrics', 'nextForecast', 'nextMonthNumber', 'nextMonthName', 'targetYear',
            'periodStatusList', 'savedForecasts', 'allAlphaResults', 'bestAlpha',
            'selectionReason', 'reasonOtomatis', 'canEvaluate', 'hasData', 'lastActual',
            'sumberAlpha', 'statusKecukupan', 'statusLabel', 'warningMessage',
            'bulanObservasi', 'periodeEvaluasi', 'totalTransactions', 'positiveMonthsCount',
            'isOptimal', 'tier'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barang,id',
            'tahun' => 'required|integer',
            'bulan' => 'required|integer|between:1,12',
            'alpha' => 'required|numeric|between:0.01,0.99',
            'permintaan_aktual' => 'required|numeric|min:0',
            'nilai_peramalan' => 'required|numeric|min:0',
            'mad' => 'nullable|numeric|min:0',
            'mse' => 'nullable|numeric|min:0',
            'mape' => 'nullable|numeric|min:0',
            'mode' => 'nullable|string|in:otomatis,manual',
            'sumber_alpha' => 'nullable|string|in:optimasi,optimasi_awal,sementara,manual',
            'bulan_observasi' => 'nullable|integer|min:0',
            'periode_evaluasi' => 'nullable|integer|min:0',
            'is_recommended' => 'nullable|boolean',
        ]);

        $error = abs($validated['permintaan_aktual'] - $validated['nilai_peramalan']);
        $mode = $validated['mode'] ?? 'otomatis';
        $sumberAlpha = $validated['sumber_alpha'] ?? ($mode === 'otomatis' ? 'optimasi' : 'manual');
        $bulanObservasi = (int) ($validated['bulan_observasi'] ?? 0);
        $periodeEvaluasi = (int) ($validated['periode_evaluasi'] ?? 0);

        $mapeDesc = (isset($validated['mape']) && $validated['mape'] !== null)
            ? number_format((float) $validated['mape'], 2).'%'
            : 'N/A';

        if ($mode === 'otomatis') {
            if ($sumberAlpha === 'sementara') {
                $keterangan = sprintf(
                    'Hasil peramalan SES (Mode Otomatis - Alpha Sementara: α = %.2f, Data Terbatas: %d Bulan, MAD: %.2f, MSE: %.2f, MAPE: %s)',
                    $validated['alpha'],
                    $bulanObservasi,
                    $validated['mad'] ?? 0,
                    $validated['mse'] ?? 0,
                    $mapeDesc
                );
            } elseif ($sumberAlpha === 'optimasi_awal') {
                $keterangan = sprintf(
                    'Hasil peramalan SES (Mode Otomatis - Optimasi Awal: α = %.2f, Observasi: %d Bulan, Evaluasi: %d Periode, MAD: %.2f, MSE: %.2f, MAPE: %s)',
                    $validated['alpha'],
                    $bulanObservasi,
                    $periodeEvaluasi,
                    $validated['mad'] ?? 0,
                    $validated['mse'] ?? 0,
                    $mapeDesc
                );
            } else {
                $keterangan = sprintf(
                    'Hasil peramalan SES (Mode Otomatis - Rekomendasi Optimal: α = %.2f, Observasi: %d Bulan, Evaluasi: %d Periode, MAD: %.2f, MSE: %.2f, MAPE: %s)',
                    $validated['alpha'],
                    $bulanObservasi,
                    $periodeEvaluasi,
                    $validated['mad'] ?? 0,
                    $validated['mse'] ?? 0,
                    $mapeDesc
                );
            }
        } else {
            $keterangan = sprintf(
                'Hasil peramalan SES (Mode Manual: α = %.2f, Observasi: %d Bulan, MAD: %.2f, MSE: %.2f, MAPE: %s)',
                $validated['alpha'],
                $bulanObservasi,
                $validated['mad'] ?? 0,
                $validated['mse'] ?? 0,
                $mapeDesc
            );
        }

        Peramalan::updateOrCreate(
            [
                'barang_id' => $validated['barang_id'],
                'tahun' => $validated['tahun'],
                'bulan' => $validated['bulan'],
                'alpha' => $validated['alpha'],
            ],
            [
                'pengguna_id' => auth()->id(),
                'permintaan_aktual' => $validated['permintaan_aktual'],
                'nilai_peramalan' => $validated['nilai_peramalan'],
                'error' => $error,
                'mad' => $validated['mad'] ?? 0,
                'mse' => $validated['mse'] ?? 0,
                'mape' => $validated['mape'] ?? null,
                'mode' => $mode,
                'sumber_alpha' => $sumberAlpha,
                'bulan_observasi' => $bulanObservasi,
                'periode_evaluasi' => $periodeEvaluasi,
                'is_forecast' => true,
                'keterangan' => $keterangan,
            ]
        );

        $monthName = PeramalanSesService::MONTH_NAMES[$validated['bulan']] ?? "Bulan {$validated['bulan']}";

        return redirect()->back()->with('success', "Hasil peramalan ({$monthName} {$validated['tahun']}: {$validated['nilai_peramalan']}) berhasil disimpan ke basis data!");
    }
}
