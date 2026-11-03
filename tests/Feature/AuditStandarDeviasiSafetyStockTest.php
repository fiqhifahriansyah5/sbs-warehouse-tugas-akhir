<?php

namespace Tests\Feature;

use App\Http\Controllers\PengendalianPersediaanController;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\DetailBarangKeluar;
use App\Models\JenisBarang;
use App\Models\Pengguna;
use App\Models\Peramalan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class AuditStandarDeviasiSafetyStockTest extends TestCase
{
    use RefreshDatabase;

    protected Pengguna $admin;

    protected JenisBarang $jenis;

    protected Barang $barangTarget;

    protected Barang $barangLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'nama' => 'Admin Auditor Persediaan',
            'username' => 'adminaudit',
            'email' => 'adminaudit@sbs.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->jenis = JenisBarang::create([
            'kode_jenis' => 'JB-ATSIRI',
            'nama_jenis' => 'Minyak Atsiri',
            'keterangan' => 'Kategori minyak atsiri',
        ]);

        $this->barangTarget = Barang::create([
            'kode_barang' => 'MKP-001',
            'nama_barang' => 'Minyak Kayu Putih SBS',
            'jenis_barang_id' => $this->jenis->id,
            'satuan' => 'botol',
            'stok' => 77,
            'stok_minimum' => 13,
            'lead_time' => 5,
            'harga_beli' => 25000,
            'harga_jual' => 35000,
            'is_active' => true,
        ]);

        $this->barangLain = Barang::create([
            'kode_barang' => 'MTL-002',
            'nama_barang' => 'Minyak Telon SBS',
            'jenis_barang_id' => $this->jenis->id,
            'satuan' => 'botol',
            'stok' => 50,
            'stok_minimum' => 10,
            'lead_time' => 7,
            'harga_beli' => 20000,
            'harga_jual' => 30000,
            'is_active' => true,
        ]);
    }

    public function test_kasus_1_dan_5_periode_tanpa_transaksi_menghasilkan_std_dev_nol(): void
    {
        $controller = new PengendalianPersediaanController;
        $req = new Request(['barang_id' => $this->barangTarget->id, 'tahun' => 2026, 'bulan' => 11]);

        $response = $controller->index($req);
        $calc = $response->getData()['calculation'];

        $this->assertEquals(0.0, $calc['standar_deviasi']);
        $this->assertEquals(0.0, $calc['auto_std_dev']);
        $this->assertStringContainsString('Data transaksi historis belum tersedia', $calc['std_dev_source']);
    }

    public function test_kasus_2_beberapa_transaksi_pada_tanggal_yang_sama_dijumlahkan_sebelum_dihitung(): void
    {
        // 2 transaksi pada tanggal yang sama: 2026-03-10 (10 botol + 15 botol = 25 botol)
        $bk1 = BarangKeluar::create([
            'no_transaksi' => 'BK-20260310-0001',
            'tujuan' => 'Klinik A',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-03-10',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk1->id,
            'barang_id' => $this->barangTarget->id,
            'jumlah' => 10,
            'harga_satuan' => 25000,
            'subtotal' => 250000,
        ]);

        $bk2 = BarangKeluar::create([
            'no_transaksi' => 'BK-20260310-0002',
            'tujuan' => 'Klinik B',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-03-10',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk2->id,
            'barang_id' => $this->barangTarget->id,
            'jumlah' => 15,
            'harga_satuan' => 25000,
            'subtotal' => 375000,
        ]);

        // 1 transaksi di tanggal lain: 2026-03-24 (25 botol)
        $bk3 = BarangKeluar::create([
            'no_transaksi' => 'BK-20260324-0001',
            'tujuan' => 'Apotek C',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-03-24',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk3->id,
            'barang_id' => $this->barangTarget->id,
            'jumlah' => 25,
            'harga_satuan' => 25000,
            'subtotal' => 625000,
        ]);

        $controller = new PengendalianPersediaanController;
        $req = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 4, // Target April 2026 -> Cutoff 31 Maret 2026
            'tanggal_mulai' => '2026-03-01',
            'tanggal_akhir' => '2026-03-31',
        ]);

        $response = $controller->index($req);
        $calc = $response->getData()['calculation'];

        // Rentang 31 hari di bulan Maret 2026.
        // Tgl 10: 25 botol, Tgl 24: 25 botol. 29 hari lainnya: 0 botol.
        // Total = 50 botol. Mean = 50 / 31 = 1.612903.
        $this->assertGreaterThan(0, $calc['standar_deviasi']);
        $this->assertStringContainsString('31 hari', $calc['std_dev_source']);
        $this->assertStringContainsString('total 50 botol', $calc['std_dev_source']);
    }

    public function test_kasus_3_data_hanya_berasal_dari_barang_yang_dipilih(): void
    {
        // Transaksi barang target (10 botol)
        $bk1 = BarangKeluar::create([
            'no_transaksi' => 'BK-20260501-0001',
            'tujuan' => 'Toko A',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-05-01',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk1->id,
            'barang_id' => $this->barangTarget->id,
            'jumlah' => 10,
            'harga_satuan' => 25000,
            'subtotal' => 250000,
        ]);

        // Transaksi barang LAIN dengan kuantitas ekstrem (500 botol)
        $bk2 = BarangKeluar::create([
            'no_transaksi' => 'BK-20260502-0001',
            'tujuan' => 'Toko B',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-05-02',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk2->id,
            'barang_id' => $this->barangLain->id,
            'jumlah' => 500,
            'harga_satuan' => 20000,
            'subtotal' => 10000000,
        ]);

        $controller = new PengendalianPersediaanController;
        $req = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 6, // Target Juni 2026 -> Cutoff 31 Mei 2026
            'tanggal_mulai' => '2026-05-01',
            'tanggal_akhir' => '2026-05-31',
        ]);

        $response = $controller->index($req);
        $calc = $response->getData()['calculation'];

        // Total demand barang target HARUS 10, tidak boleh tercampur 500 dari barang lain
        $this->assertStringContainsString('total 10 botol', $calc['std_dev_source']);
    }

    public function test_kasus_4_rentang_tanggal_mencakup_batas_awal_dan_akhir_periode(): void
    {
        $bk = BarangKeluar::create([
            'no_transaksi' => 'BK-20260615-0001',
            'tujuan' => 'Toko A',
            'pengguna_id' => $this->admin->id,
            'tanggal_keluar' => '2026-06-15',
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk->id,
            'barang_id' => $this->barangTarget->id,
            'jumlah' => 20,
            'harga_satuan' => 25000,
            'subtotal' => 500000,
        ]);

        $controller = new PengendalianPersediaanController;
        // Target Juli 2026 (bulan = 7): cutoff adalah 30 Juni 2026 (T - 1)
        // Transaksi pertama adalah 15 Juni 2026 (startOfMonth: 01 Jun 2026)
        // Periode observasi otomatis adalah 01 Jun 2026 s.d. 30 Jun 2026 (30 hari)
        $req = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 7,
        ]);

        $response = $controller->index($req);
        $calc = $response->getData()['calculation'];

        $this->assertStringContainsString('01 Jun 2026 s.d. 30 Jun 2026', $calc['std_dev_source']);
        $this->assertStringContainsString('30 hari', $calc['std_dev_source']);
    }

    public function test_kasus_6_perbedaan_matematis_standar_deviasi_sampel_dan_populasi(): void
    {
        // Simulasi deret 10 hari: 9 hari bernilai 0, 1 hari bernilai 20
        // Data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 20]
        // Mean = 20 / 10 = 2.0
        // Sum Sq Diff = 9 * (0 - 2)^2 + 1 * (20 - 2)^2 = 9 * 4 + 324 = 36 + 324 = 360
        // Sample Variance (s^2) = 360 / (10 - 1) = 360 / 9 = 40.0 => s = sqrt(40) = 6.324555
        // Population Variance (sigma^2) = 360 / 10 = 36.0 => sigma = sqrt(36) = 6.0
        $data = [0, 0, 0, 0, 0, 0, 0, 0, 0, 20];
        $n = count($data);
        $mean = array_sum($data) / $n;
        $sumSq = 0.0;
        foreach ($data as $v) {
            $sumSq += pow($v - $mean, 2);
        }

        $s_sample = sqrt($sumSq / ($n - 1));
        $s_pop = sqrt($sumSq / $n);

        $this->assertEquals(6.32, round($s_sample, 2));
        $this->assertEquals(6.00, round($s_pop, 2));
        $this->assertNotEquals(round($s_sample, 2), round($s_pop, 2));
    }

    public function test_kasus_7_perubahan_lead_time_memengaruhi_safety_stock_dan_rop(): void
    {
        // Siapkan ramalan SES November 2026
        Peramalan::create([
            'barang_id' => $this->barangTarget->id,
            'pengguna_id' => $this->admin->id,
            'tahun' => 2026,
            'bulan' => 11,
            'alpha' => 0.30,
            'permintaan_aktual' => 20,
            'nilai_peramalan' => 40.63,
            'error' => 20.63,
            'mad' => 7.26,
            'mape' => 24.34,
            'is_forecast' => true,
            'keterangan' => 'Rekomendasi Sistem',
        ]);

        $controller = new PengendalianPersediaanController;

        // Lead time 5 hari
        $req5 = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 11,
            'lead_time' => 5,
            'service_level' => 95,
            'standar_deviasi' => 5.76,
        ]);
        $res5 = $controller->index($req5)->getData()['calculation'];
        // SS = ceil(1.65 * 5.76 * sqrt(5)) = ceil(21.252) = 22
        // ROP = ceil((40.63 / 30 * 5) + 22) = ceil(6.7717 + 22) = ceil(28.772) = 29
        $this->assertEquals(22, $res5['safety_stock']);
        $this->assertEquals(29, $res5['reorder_point']);

        // Lead time bertambah menjadi 10 hari
        $req10 = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 11,
            'lead_time' => 10,
            'service_level' => 95,
            'standar_deviasi' => 5.76,
        ]);
        $res10 = $controller->index($req10)->getData()['calculation'];
        // SS = ceil(1.65 * 5.76 * sqrt(10)) = ceil(30.054) = 31
        // ROP = ceil((40.63 / 30 * 10) + 31) = ceil(13.5433 + 31) = ceil(44.543) = 45
        $this->assertEquals(31, $res10['safety_stock']);
        $this->assertEquals(45, $res10['reorder_point']);
    }

    public function test_kasus_8_perubahan_alpha_memperbarui_ramalan_tetapi_tidak_mengubah_standar_deviasi_historis(): void
    {
        // Ramalan untuk alpha 0.30 (40.63 botol)
        Peramalan::create([
            'barang_id' => $this->barangTarget->id,
            'pengguna_id' => $this->admin->id,
            'tahun' => 2026,
            'bulan' => 11,
            'alpha' => 0.30,
            'permintaan_aktual' => 20,
            'nilai_peramalan' => 40.63,
            'error' => 20.63,
            'mad' => 7.26,
            'mape' => 24.34,
            'is_forecast' => true,
            'keterangan' => 'Rekomendasi Sistem',
        ]);

        // Ramalan untuk alpha 0.20 (42.39 botol)
        Peramalan::create([
            'barang_id' => $this->barangTarget->id,
            'pengguna_id' => $this->admin->id,
            'tahun' => 2026,
            'bulan' => 11,
            'alpha' => 0.20,
            'permintaan_aktual' => 20,
            'nilai_peramalan' => 42.39,
            'error' => 22.39,
            'mad' => 7.54,
            'mape' => 24.34,
            'is_forecast' => true,
            'keterangan' => 'Manual',
        ]);

        $controller = new PengendalianPersediaanController;

        $reqAlpha03 = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 11,
            'alpha' => 0.30,
            'standar_deviasi' => 5.76,
        ]);
        $res03 = $controller->index($reqAlpha03)->getData()['calculation'];
        $this->assertEquals(40.63, $res03['ses_monthly_forecast']);
        $this->assertEquals(1.35433, $res03['permintaan_harian']);
        $this->assertEquals(5.76, $res03['standar_deviasi']);

        $reqAlpha02 = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 11,
            'alpha' => 0.20,
            'standar_deviasi' => 5.76,
        ]);
        $res02 = $controller->index($reqAlpha02)->getData()['calculation'];
        $this->assertEquals(42.39, $res02['ses_monthly_forecast']);
        $this->assertEquals(round(42.39 / 30, 5), $res02['permintaan_harian']);
        // Standar deviasi tetap sama (5.76) karena merupakan parameter variabilitas historis riil
        $this->assertEquals(5.76, $res02['standar_deviasi']);
    }

    public function test_batas_periode_historis_tidak_melewati_hari_terakhir_bulan_sebelum_bulan_target(): void
    {
        // Masukkan 19 transaksi riil Minyak Kayu Putih SBS tahun 2026 (Januari s.d. Oktober 2026)
        $txData = [
            ['tgl' => '2026-01-15', 'qty' => 20],
            ['tgl' => '2026-01-28', 'qty' => 20],
            ['tgl' => '2026-02-12', 'qty' => 25],
            ['tgl' => '2026-02-25', 'qty' => 20],
            ['tgl' => '2026-03-10', 'qty' => 25],
            ['tgl' => '2026-03-24', 'qty' => 25],
            ['tgl' => '2026-04-10', 'qty' => 22],
            ['tgl' => '2026-04-24', 'qty' => 21],
            ['tgl' => '2026-05-10', 'qty' => 24],
            ['tgl' => '2026-05-24', 'qty' => 24],
            ['tgl' => '2026-06-10', 'qty' => 26],
            ['tgl' => '2026-06-24', 'qty' => 26],
            ['tgl' => '2026-07-10', 'qty' => 23],
            ['tgl' => '2026-07-24', 'qty' => 23],
            ['tgl' => '2026-08-10', 'qty' => 28],
            ['tgl' => '2026-08-24', 'qty' => 27],
            ['tgl' => '2026-09-10', 'qty' => 25],
            ['tgl' => '2026-09-24', 'qty' => 25],
            ['tgl' => '2026-10-10', 'qty' => 20],
        ];

        foreach ($txData as $i => $row) {
            $bk = BarangKeluar::create([
                'no_transaksi' => sprintf('BK-AUDIT-%04d', $i + 1),
                'tujuan' => 'Distribusi Audit',
                'pengguna_id' => $this->admin->id,
                'tanggal_keluar' => $row['tgl'],
                'status' => 'confirmed',
            ]);
            DetailBarangKeluar::create([
                'barang_keluar_id' => $bk->id,
                'barang_id' => $this->barangTarget->id,
                'jumlah' => $row['qty'],
                'harga_satuan' => 25000,
                'subtotal' => $row['qty'] * 25000,
            ]);
        }

        $controller = new PengendalianPersediaanController;

        // 1. Target April 2026: data otomatis dibatasi sampai 31 Maret 2026 (90 hari) -> STDEV.S = 5.68
        // Transaksi April–Oktober 2026 tidak boleh memengaruhi nilai ini.
        $reqApr = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 4,
        ]);
        $resApr = $controller->index($reqApr)->getData()['calculation'];
        $this->assertEquals(5.68, $resApr['standar_deviasi']);
        $this->assertStringContainsString('01 Jan 2026 s.d. 31 Mar 2026', $resApr['std_dev_source']);
        $this->assertStringContainsString('90 hari', $resApr['std_dev_source']);
        $this->assertStringContainsString('total 135 botol', $resApr['std_dev_source']);

        // 2. Target Oktober 2026: data otomatis dibatasi sampai 30 September 2026 (273 hari) -> STDEV.S = 5.96
        // Transaksi 10 Oktober 2026 tidak boleh memengaruhi nilai ini.
        $reqOkt = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 10,
        ]);
        $resOkt = $controller->index($reqOkt)->getData()['calculation'];
        $this->assertEquals(5.96, $resOkt['standar_deviasi']);
        $this->assertStringContainsString('01 Jan 2026 s.d. 30 Sep 2026', $resOkt['std_dev_source']);
        $this->assertStringContainsString('273 hari', $resOkt['std_dev_source']);
        $this->assertStringContainsString('total 429 botol', $resOkt['std_dev_source']);

        // 3. Target November 2026: data mencakup hingga 31 Oktober 2026 (304 hari) -> STDEV.S = 5.76
        // Transaksi 10 Oktober 2026 diikutsertakan.
        $reqNov = new Request([
            'barang_id' => $this->barangTarget->id,
            'tahun' => 2026,
            'bulan' => 11,
        ]);
        $resNov = $controller->index($reqNov)->getData()['calculation'];
        $this->assertEquals(5.76, $resNov['standar_deviasi']);
        $this->assertStringContainsString('01 Jan 2026 s.d. 31 Oct 2026', $resNov['std_dev_source']);
        $this->assertStringContainsString('304 hari', $resNov['std_dev_source']);
        $this->assertStringContainsString('total 449 botol', $resNov['std_dev_source']);
    }
}
