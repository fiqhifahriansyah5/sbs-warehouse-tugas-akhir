<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailBarangKeluar;
use App\Models\DetailBarangMasuk;
use App\Models\JenisBarang;
use App\Models\Pengguna;
use App\Models\Supplier;
use App\Services\PeramalanSesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeramalanSesOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected Pengguna $admin;

    protected JenisBarang $jenis;

    protected Supplier $supplier;

    protected Barang $barangA;

    protected Barang $barangB;

    protected PeramalanSesService $sesService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sesService = app(PeramalanSesService::class);

        $this->admin = Pengguna::create([
            'nama' => 'Admin Test',
            'username' => 'admintest',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->jenis = JenisBarang::create([
            'kode_jenis' => 'JB-ATSIRI',
            'nama_jenis' => 'Minyak Atsiri',
            'keterangan' => 'Kategori herbal',
        ]);

        $this->supplier = Supplier::create([
            'kode_supplier' => 'SPL-001',
            'nama_supplier' => 'PT Sumber Atsiri',
            'telepon' => '08123456789',
            'alamat' => 'Jl. Atsiri No. 1',
        ]);

        $this->barangA = Barang::create([
            'kode_barang' => 'MKP-001',
            'nama_barang' => 'Minyak Kayu Putih SBS',
            'jenis_barang_id' => $this->jenis->id,
            'satuan' => 'Botol',
            'stok' => 50,
            'stok_minimum' => 15,
            'lead_time' => 5,
            'harga_beli' => 100000,
            'harga_jual' => 140000,
            'is_active' => true,
        ]);

        $this->barangB = Barang::create([
            'kode_barang' => 'MNL-002',
            'nama_barang' => 'Minyak Nilam SBS',
            'jenis_barang_id' => $this->jenis->id,
            'satuan' => 'Botol',
            'stok' => 40,
            'stok_minimum' => 10,
            'lead_time' => 7,
            'harga_beli' => 200000,
            'harga_jual' => 280000,
            'is_active' => true,
        ]);
    }

    /**
     * 1. Uji Rumus SES dan Inisialisasi Periode Pertama: F_1 = A_1, F_t = alpha*A_(t-1) + (1-alpha)*F_(t-1).
     */
    public function test_rumus_ses_dan_inisialisasi_periode_pertama(): void
    {
        $monthlyActual = [
            1 => 40.0,
            2 => 45.0,
            3 => 50.0,
        ];

        $alpha = 0.2;
        $result = $this->sesService->calculateSesForAlpha($monthlyActual, $alpha, 2026);

        $data = $result['peramalan_data'];

        // Periode 1: Inisialisasi F_1 = A_1
        $this->assertEquals(40.0, $data[0]['aktual']);
        $this->assertEquals(40.0, $data[0]['peramalan']);
        $this->assertEquals(0.0, $data[0]['error']);

        // Periode 2: F_2 = 0.2*40 + 0.8*40 = 40.0, Error = 45 - 40 = 5.0
        $this->assertEquals(45.0, $data[1]['aktual']);
        $this->assertEquals(40.0, $data[1]['peramalan']);
        $this->assertEquals(5.0, $data[1]['error']);
        $this->assertEquals(5.0, $data[1]['abs_error']);

        // Periode 3: F_3 = 0.2*45 + 0.8*40 = 9 + 32 = 41.0, Error = 50 - 41 = 9.0
        $this->assertEquals(50.0, $data[2]['aktual']);
        $this->assertEquals(41.0, $data[2]['peramalan']);
        $this->assertEquals(9.0, $data[2]['error']);
        $this->assertEquals(9.0, $data[2]['abs_error']);

        // Ramalan Target t=4 (April): F_4 = 0.2*50 + 0.8*41 = 10 + 32.8 = 42.8
        $this->assertEquals(42.80, $result['next_forecast']);
        $this->assertEquals(4, $result['next_month_number']);
        $this->assertEquals(2026, $result['target_year']);

        // MAD = (5 + 9) / 2 = 7.00
        $this->assertEquals(7.00, $result['metrics']['mad']);
        // MSE = (5^2 + 9^2) / 2 = (25 + 81) / 2 = 53.00
        $this->assertEquals(53.00, $result['metrics']['mse']);
    }

    /**
     * 2. Uji Penanganan Data 1 Bulan Observasi (Tier 1: Data Sangat Terbatas).
     * SES dapat menghasilkan ramalan F_2 = A_1, evaluasi akurasi belum ada (n=0),
     * Mode Otomatis menggunakan alpha sementara (0.2) tanpa mengklaim optimasi.
     */
    public function test_penanganan_data_1_bulan_observasi(): void
    {
        $monthlyActual = [1 => 50.0];

        $eval = $this->sesService->evaluateAllAlphas($monthlyActual, 2026, 'otomatis');

        $this->assertTrue($eval['has_data']);
        $this->assertEquals(1, $eval['bulan_observasi']);
        $this->assertEquals(0, $eval['periode_evaluasi']);
        $this->assertEquals(1, $eval['tier']);
        $this->assertEquals(0.2, $eval['best_alpha']);
        $this->assertEquals('sementara', $eval['sumber_alpha']);
        $this->assertFalse($eval['is_optimal']);
        $this->assertNotNull($eval['warning']);
        $this->assertStringContainsString('alpha sementara', $eval['reason']);

        // Ramalan berikutnya F_2 = 50
        $this->assertEquals(50.0, $eval['active_result']['next_forecast']);
        $this->assertEquals(2, $eval['active_result']['next_month_number']);

        // Mode Manual tetap dapat digunakan untuk 1 bulan
        $evalManual = $this->sesService->evaluateAllAlphas($monthlyActual, 2026, 'manual', 0.6);
        $this->assertEquals(0.6, $evalManual['selected_alpha']);
        $this->assertEquals('manual', $evalManual['sumber_alpha']);
        $this->assertEquals(50.0, $evalManual['active_result']['next_forecast']);
    }

    /**
     * 3. Uji Penanganan Data 2 Bulan Observasi (Tier 2: Inisialisasi F_2 = A_1 Menghasilkan MAD Identik).
     * Mode Otomatis menggunakan alpha sementara (0.2) karena seluruh alpha memiliki error sama di periode 2.
     */
    public function test_penanganan_data_2_bulan_observasi(): void
    {
        $monthlyActual = [
            1 => 40.0,
            2 => 50.0,
        ];

        $eval = $this->sesService->evaluateAllAlphas($monthlyActual, 2026, 'otomatis');

        $this->assertTrue($eval['has_data']);
        $this->assertEquals(2, $eval['bulan_observasi']);
        $this->assertEquals(1, $eval['periode_evaluasi']);
        $this->assertEquals(2, $eval['tier']);
        $this->assertEquals(0.2, $eval['best_alpha']);
        $this->assertEquals('sementara', $eval['sumber_alpha']);
        $this->assertFalse($eval['is_optimal']);

        // Pastikan seluruh 9 kandidat alpha memiliki nilai MAD yang sama persis (10.0) di periode 2
        foreach ($eval['candidates'] as $c) {
            $this->assertEquals(10.0, $c['metrics']['mad']);
            $this->assertEquals(100.0, $c['metrics']['mse']);
        }

        // Mode manual tetap dapat memilih alpha
        $evalManual = $this->sesService->evaluateAllAlphas($monthlyActual, 2026, 'manual', 0.8);
        $this->assertEquals(0.8, $evalManual['selected_alpha']);
        $this->assertEquals('manual', $evalManual['sumber_alpha']);
    }

    /**
     * 4. Uji Penanganan Data 3 sampai 5 Bulan Observasi (Tier 3: Evaluasi Awal).
     * Kandidat alpha menghasilkan error berbeda mulai t=3. Memilih MAD terkecil dengan peringatan awal.
     */
    public function test_penanganan_data_3_sampai_5_bulan_observasi(): void
    {
        foreach ([3, 4, 5] as $monthsCount) {
            $monthlyActual = [];
            for ($m = 1; $m <= $monthsCount; $m++) {
                $monthlyActual[$m] = 30.0 + ($m * 5); // 35, 40, 45, ...
            }

            $eval = $this->sesService->evaluateAllAlphas($monthlyActual, 2026, 'otomatis');

            $this->assertTrue($eval['has_data']);
            $this->assertEquals($monthsCount, $eval['bulan_observasi']);
            $this->assertEquals($monthsCount - 1, $eval['periode_evaluasi']);
            $this->assertEquals(3, $eval['tier']);
            $this->assertEquals('optimasi_awal', $eval['sumber_alpha']);
            $this->assertTrue($eval['is_optimal']);
            $this->assertNotNull($eval['warning']);
            $this->assertStringContainsString('rekomendasi awal', strtolower($eval['reason']));
        }
    }

    /**
     * 5. Uji Penanganan Data 6 sampai 12 Bulan Observasi (Tier 4: Data Memadai).
     */
    public function test_penanganan_data_6_sampai_12_bulan_observasi(): void
    {
        // Pola data variatif realistis untuk 12 bulan
        $demandPattern = [
            1 => 45.0, 2 => 52.0, 3 => 48.0, 4 => 60.0, 5 => 55.0, 6 => 62.0,
            7 => 58.0, 8 => 65.0, 9 => 70.0, 10 => 68.0, 11 => 72.0, 12 => 75.0,
        ];

        for ($monthsCount = 6; $monthsCount <= 12; $monthsCount++) {
            $monthlyActual = array_slice($demandPattern, 0, $monthsCount, true);

            $eval = $this->sesService->evaluateAllAlphas($monthlyActual, 2026, 'otomatis');

            $this->assertTrue($eval['has_data']);
            $this->assertEquals($monthsCount, $eval['bulan_observasi']);
            $this->assertEquals($monthsCount - 1, $eval['periode_evaluasi']);
            $this->assertEquals(4, $eval['tier']);
            $this->assertEquals('optimasi', $eval['sumber_alpha']);
            $this->assertTrue($eval['is_optimal']);
            $this->assertNull($eval['warning']);

            // Pastikan alpha terpilih benar-benar memiliki MAD terkecil
            $bestAlpha = $eval['best_alpha'];
            $bestMad = $eval['candidates'][number_format($bestAlpha, 1)]['metrics']['mad'];

            foreach ($eval['candidates'] as $c) {
                $this->assertGreaterThanOrEqual($bestMad, $c['metrics']['mad']);
            }
        }
    }

    /**
     * 6. Uji Aturan Pemecah Seri: MAD Sama -> MSE Terkecil -> Alpha Terkecil.
     */
    public function test_aturan_pemecah_seri_mad_mse_alpha_terkecil(): void
    {
        // Kasus ketika data datar konstan (semua MAD = 0, MSE = 0, MAPE = 0)
        $flatData = [1 => 50.0, 2 => 50.0, 3 => 50.0, 4 => 50.0];

        $eval = $this->sesService->evaluateAllAlphas($flatData, 2026, 'otomatis');

        // Tie-breaker ketiga: memilih alpha terkecil (0.1)
        $this->assertEquals(0.1, $eval['best_alpha']);
    }

    /**
     * 7. Uji Periode dengan Permintaan Nol di Tengah Deret Waktu (Nihil Transaksi).
     */
    public function test_penanganan_periode_dengan_permintaan_nol(): void
    {
        $monthlyActual = [
            1 => 40.0,
            2 => 0.0, // Bulan 2 nihil
            3 => 30.0,
            4 => 0.0, // Bulan 4 nihil
        ];

        $result = $this->sesService->calculateSesForAlpha($monthlyActual, 0.3, 2026);

        $this->assertEquals(4, count($result['peramalan_data']));
        $this->assertNull($result['peramalan_data'][1]['ape']); // t=2 tidak ada pembagian dengan nol
        $this->assertNull($result['peramalan_data'][3]['ape']); // t=4 tidak ada pembagian dengan nol
        $this->assertNotNull($result['peramalan_data'][2]['ape']); // t=3 valid
        $this->assertEquals(1, $result['metrics']['mape_count']);
        $this->assertTrue($result['metrics']['is_mape_valid']);
        $this->assertEquals(3, $result['metrics']['eval_count']); // t=2,3,4 dievaluasi untuk MAD & MSE
    }

    /**
     * 8. Uji Seluruh Periode Evaluasi Bernilai Nol (MAPE Harus Null / N/A, Bukan 0%).
     */
    public function test_seluruh_periode_evaluasi_nol_menghasilkan_mape_null(): void
    {
        $monthlyActual = [
            1 => 0.0,
            2 => 0.0,
            3 => 0.0,
        ];

        $result = $this->sesService->calculateSesForAlpha($monthlyActual, 0.2, 2026);

        $this->assertEquals(0.0, $result['metrics']['mad']);
        $this->assertEquals(0.0, $result['metrics']['mse']);
        $this->assertNull($result['metrics']['mape']);
        $this->assertFalse($result['metrics']['is_mape_valid']);
    }

    /**
     * 9. Uji Penanganan Pergantian Tahun dari Desember ke Januari Tahun Berikutnya.
     */
    public function test_pergantian_tahun_dari_desember_ke_januari(): void
    {
        $monthlyActual = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyActual[$m] = 50.0;
        }

        $result = $this->sesService->calculateSesForAlpha($monthlyActual, 0.2, 2026);

        // Periode target berikutnya haruslah Januari tahun 2027
        $this->assertEquals(1, $result['next_month_number']);
        $this->assertEquals(2027, $result['target_year']);
        $this->assertEquals('Januari 2027', $result['next_month_name']);
    }

    /**
     * 10. Uji Isolasi Data: Hanya Barang Keluar Berstatus Confirmed Milik Produk Terpilih yang Dihitung.
     */
    public function test_hanya_barang_keluar_confirmed_produk_terpilih_yang_dihitung(): void
    {
        // 1. Transaksi confirmed barang A di Januari 2026
        $bk1 = BarangKeluar::create([
            'no_transaksi' => 'BK-202601-001',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-01-15',
            'tujuan' => 'Customer A',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk1->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 20,
            'harga_satuan' => 140000,
            'subtotal' => 2800000,
        ]);

        // 2. Transaksi draft barang A (tidak boleh masuk perhitungan)
        $bkDraft = BarangKeluar::create([
            'no_transaksi' => 'BK-202601-DRAFT',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-01-20',
            'tujuan' => 'Draft Customer',
            'status' => 'draft',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bkDraft->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 999,
            'harga_satuan' => 140000,
            'subtotal' => 999 * 140000,
        ]);

        // 3. Transaksi confirmed barang B (tidak boleh memengaruhi barang A)
        $bkBarangB = BarangKeluar::create([
            'no_transaksi' => 'BK-202601-002',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-01-25',
            'tujuan' => 'Customer B',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bkBarangB->id,
            'barang_id' => $this->barangB->id,
            'jumlah' => 500,
            'harga_satuan' => 280000,
            'subtotal' => 500 * 280000,
        ]);

        // 4. Barang Masuk barang A (tidak boleh dianggap pengeluaran)
        $bm = BarangMasuk::create([
            'no_transaksi' => 'BM-202601-001',
            'supplier_id' => $this->supplier->id,
            'pengguna_id' => $this->admin->id,
            'tanggal_masuk' => '2026-01-10',
            'status' => 'confirmed',
        ]);
        DetailBarangMasuk::create([
            'barang_masuk_id' => $bm->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 100,
            'harga_satuan' => 100000,
            'subtotal' => 10000000,
        ]);

        $demandData = $this->sesService->getMonthlyDemandData($this->barangA->id, 2026);

        // Hanya transaksi BK-202601-001 sebesar 20 botol yang terhitung
        $this->assertEquals([1 => 20.0], $demandData['monthly_actual']);
        $this->assertEquals(1, $demandData['total_transactions']);
        $this->assertEquals(1, $demandData['positive_months_count']);
    }

    /**
     * 11. Uji HTTP Controller Mode Otomatis vs Mode Manual.
     */
    public function test_controller_mode_otomatis_dan_mode_manual(): void
    {
        // Buat 6 bulan transaksi keluar confirmed untuk menguji Tier 4
        foreach ([1 => 40, 2 => 45, 3 => 50, 4 => 55, 5 => 60, 6 => 65] as $month => $qty) {
            $bk = BarangKeluar::create([
                'no_transaksi' => "BK-20260{$month}-001",
                'pengguna_id' => $this->admin->id,
                'tanggal_keluar' => sprintf('2026-%02d-15', $month),
                'tujuan' => 'Customer Test',
                'status' => 'confirmed',
            ]);
            DetailBarangKeluar::create([
                'barang_keluar_id' => $bk->id,
                'barang_id' => $this->barangA->id,
                'jumlah' => $qty,
                'harga_satuan' => 140000,
                'subtotal' => $qty * 140000,
            ]);
        }

        // A. Mode Otomatis (Default): Menggunakan best alpha
        $responseOtomatis = $this->actingAs($this->admin)
            ->get(route('peramalan.index', [
                'barang_id' => $this->barangA->id,
                'tahun' => 2026,
                'mode' => 'otomatis',
            ]));

        $responseOtomatis->assertStatus(200);
        $responseOtomatis->assertViewHas('mode', 'otomatis');
        $responseOtomatis->assertViewHas('sumberAlpha', 'optimasi');
        $responseOtomatis->assertSee('Mode Otomatis: Hasil Optimasi Sistem');

        // B. Mode Manual: Memilih alpha 0.5 secara eksplisit
        $responseManual = $this->actingAs($this->admin)
            ->get(route('peramalan.index', [
                'barang_id' => $this->barangA->id,
                'tahun' => 2026,
                'mode' => 'manual',
                'alpha' => '0.5',
            ]));

        $responseManual->assertStatus(200);
        $responseManual->assertViewHas('mode', 'manual');
        $responseManual->assertViewHas('alpha', 0.5);
        $responseManual->assertViewHas('sumberAlpha', 'manual');
        $responseManual->assertSee('Mode Manual Aktif');
    }

    /**
     * 12. Uji Simpan Hasil Peramalan dan Integrasi dengan Modul Safety Stock & ROP.
     */
    public function test_simpan_hasil_peramalan_dan_integrasi_pengendalian_persediaan(): void
    {
        // Simpan hasil peramalan target bulan 7 tahun 2026
        $storeResponse = $this->actingAs($this->admin)
            ->post(route('peramalan.store'), [
                'barang_id' => $this->barangA->id,
                'tahun' => 2026,
                'bulan' => 7,
                'alpha' => 0.30,
                'permintaan_aktual' => 65,
                'nilai_peramalan' => 58.42,
                'mad' => 5.25,
                'mse' => 32.10,
                'mape' => 10.45,
                'mode' => 'otomatis',
                'sumber_alpha' => 'optimasi',
                'bulan_observasi' => 6,
                'periode_evaluasi' => 5,
                'is_recommended' => true,
            ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('peramalan', [
            'barang_id' => $this->barangA->id,
            'tahun' => 2026,
            'bulan' => 7,
            'alpha' => '0.3000',
            'nilai_peramalan' => '58.4200',
            'mse' => '32.1000',
            'mode' => 'otomatis',
            'sumber_alpha' => 'optimasi',
            'bulan_observasi' => 6,
            'periode_evaluasi' => 5,
        ]);

        // Kunjungi modul pengendalian persediaan untuk periode target 7/2026
        $ropResponse = $this->actingAs($this->admin)
            ->get(route('pengendalian-persediaan.index', [
                'barang_id' => $this->barangA->id,
                'tahun' => 2026,
                'bulan' => 7,
                'alpha' => '0.30',
            ]));

        $ropResponse->assertStatus(200);
        $calculation = $ropResponse->viewData('calculation');

        $this->assertNotNull($calculation);
        $this->assertTrue($calculation['ses_is_available']);
        // Ramalan bulanan 58.42 -> permintaan harian 58.42 / 30 = 1.94733
        $this->assertEquals(58.42, $calculation['ses_monthly_forecast']);
        $this->assertEquals(round(58.42 / 30, 5), $calculation['auto_daily_demand']);
        $this->assertGreaterThan(0, $calculation['reorder_point']);
    }
}
