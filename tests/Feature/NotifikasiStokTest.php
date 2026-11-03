<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\Notifikasi;
use App\Models\PengendalianPersediaan;
use App\Models\Pengguna;
use App\Models\Supplier;
use App\Services\NotifikasiStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotifikasiStokTest extends TestCase
{
    use RefreshDatabase;

    protected Pengguna $admin;

    protected JenisBarang $jenis;

    protected Supplier $supplier;

    protected NotifikasiStokService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new NotifikasiStokService;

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
            'keterangan' => 'Kategori uji coba',
        ]);

        $this->supplier = Supplier::create([
            'kode_supplier' => 'SPL-001',
            'nama_supplier' => 'CV Sumber Alami',
            'telepon' => '08123456789',
            'alamat' => 'Yogyakarta',
            'is_active' => true,
        ]);
    }

    private function createBarang(array $overrides = []): Barang
    {
        return Barang::create(array_merge([
            'kode_barang' => 'TEST-BRG-'.uniqid(),
            'jenis_barang_id' => $this->jenis->id,
            'nama_barang' => 'Minyak Herbal Uji',
            'satuan' => 'Botol',
            'kemasan' => '60ml',
            'stok' => 50,
            'stok_minimum' => 10,
            'lead_time' => 7,
            'harga_beli' => 15000,
            'harga_jual' => 25000,
            'is_active' => true,
        ], $overrides));
    }

    private function setRop(Barang $barang, int $rop, int $safetyStock = 10): PengendalianPersediaan
    {
        return PengendalianPersediaan::create([
            'barang_id' => $barang->id,
            'pengguna_id' => $this->admin->id,
            'tahun' => 2026,
            'bulan' => 9,
            'permintaan_harian' => 1.5,
            'standar_deviasi' => 2.0,
            'service_level' => 95,
            'z_score' => 1.65,
            'lead_time' => 7,
            'safety_stock' => $safetyStock,
            'reorder_point' => $rop,
            'stok_saat_ini' => $barang->stok,
            'status_stok' => 'aman',
            'keterangan' => 'Pengujian ROP & Safety Stock',
        ]);
    }

    // 1. Stok di atas ROP tidak menghasilkan notifikasi warning atau kritis (kondisi AMAN)
    public function test_stok_di_atas_rop_tidak_menghasilkan_notifikasi_kritis_atau_warning(): void
    {
        $barang = $this->createBarang(['stok' => 30, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        $notif = $this->service->evaluasiStok($barang);

        $this->assertNull($notif);
        $this->assertEquals(0, Notifikasi::count());
    }

    // 2. Stok sama dengan ROP menghasilkan warning (MENIPIS)
    public function test_stok_sama_dengan_rop_menghasilkan_notifikasi_warning(): void
    {
        $barang = $this->createBarang(['stok' => 20, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        $notif = $this->service->evaluasiStok($barang);

        $this->assertNotNull($notif);
        $this->assertEquals('stok_warning', $notif->tipe);
        $this->assertEquals(20, $notif->stok_saat_ini);
        $this->assertFalse($notif->is_read);
        $this->assertStringContainsString('Stok Menipis (ROP)', $notif->judul);
    }

    // 3. Stok di bawah ROP tetapi di atas Safety Stock menghasilkan warning (MENIPIS)
    public function test_stok_di_bawah_rop_tetapi_di_atas_safety_stock_menghasilkan_warning(): void
    {
        $barang = $this->createBarang(['stok' => 15, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        $notif = $this->service->evaluasiStok($barang);

        $this->assertNotNull($notif);
        $this->assertEquals('stok_warning', $notif->tipe);
        $this->assertStringContainsString('Stok Menipis (ROP)', $notif->judul);
        $this->assertStringContainsString('15 Botol', $notif->pesan);
        $this->assertStringContainsString('Reorder Point (20 Botol)', $notif->pesan);
    }

    // 4. Stok sama dengan Safety Stock menghasilkan notifikasi KRITIS
    public function test_stok_sama_dengan_safety_stock_menghasilkan_notifikasi_kritis(): void
    {
        $barang = $this->createBarang(['stok' => 10, 'stok_minimum' => 5]);
        $this->setRop($barang, 20, 10);

        $notif = $this->service->evaluasiStok($barang);

        $this->assertNotNull($notif);
        $this->assertEquals('stok_kritis', $notif->tipe);
        $this->assertStringContainsString('Stok Kritis', $notif->judul);
        $this->assertStringContainsString('Safety Stock (10 Botol)', $notif->pesan);
    }

    // 5. Stok di bawah Safety Stock tetapi di atas nol menghasilkan notifikasi KRITIS
    public function test_stok_di_bawah_safety_stock_tetapi_di_atas_nol_menghasilkan_notifikasi_kritis(): void
    {
        $barang = $this->createBarang(['stok' => 5, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        $notif = $this->service->evaluasiStok($barang);

        $this->assertNotNull($notif);
        $this->assertEquals('stok_kritis', $notif->tipe);
        $this->assertEquals(5, $notif->stok_saat_ini);
    }

    // 6. Stok sama dengan nol menghasilkan notifikasi HABIS (prioritas tertinggi)
    public function test_stok_sama_dengan_nol_menghasilkan_notifikasi_habis(): void
    {
        $barang = $this->createBarang(['stok' => 0, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        $notif = $this->service->evaluasiStok($barang);

        $this->assertNotNull($notif);
        $this->assertEquals('stok_habis', $notif->tipe);
        $this->assertEquals(0, $notif->stok_saat_ini);
        $this->assertStringContainsString('Stok Habis', $notif->judul);
        $this->assertStringContainsString('telah habis (0 Botol)', $notif->pesan);
    }

    // 7. Nilai stok_minimum manual pada master barang tidak lagi menjadi acuan status notifikasi otomatis
    public function test_stok_minimum_manual_tidak_memengaruhi_status_notifikasi(): void
    {
        // Tetapkan stok_minimum manual bernilai besar (50), tetapi ROP = 20 dan Safety Stock = 10
        $barang = $this->createBarang(['stok' => 25, 'stok_minimum' => 50]);
        $this->setRop($barang, 20, 10);

        // Kasus A: Stok 25 (< stok_minimum manual 50, tetapi > ROP 20) -> Harus tetap AMAN
        $notifAman = $this->service->evaluasiStok($barang);
        $this->assertNull($notifAman);
        $this->assertEquals('aman', $barang->fresh()->status_stok);

        // Kasus B: Stok 15 (< stok_minimum manual 50, tetapi di antara SS 10 dan ROP 20) -> Harus MENIPIS, bukan kritis
        $barang->update(['stok' => 15]);
        $notifWarning = $this->service->evaluasiStok($barang);
        $this->assertNotNull($notifWarning);
        $this->assertEquals('stok_warning', $notifWarning->tipe);
        $this->assertEquals('warning', $barang->fresh()->status_stok);
    }

    // 8. Pengujian lengkap benchmark Minyak Kayu Putih SBS (MKP-001: ROP = 29, SS = 22, stok_min = 13)
    public function test_benchmark_mkp_001_seluruh_titik_uji_persediaan(): void
    {
        $mkp = $this->createBarang([
            'kode_barang' => 'MKP-001',
            'nama_barang' => 'Minyak Kayu Putih SBS',
            'satuan' => 'Botol',
            'stok' => 77,
            'stok_minimum' => 13,
        ]);
        $this->setRop($mkp, 29, 22);

        // Titik uji 1: Stok 77 -> AMAN (> ROP 29)
        $this->assertEquals('stok_aman', $this->service->tentukanKondisi(77, 22, 29));
        $mkp->update(['stok' => 77]);
        $this->assertEquals('aman', $mkp->fresh()->status_stok);
        $this->assertNull($this->service->evaluasiStok($mkp));

        // Titik uji 2: Stok 30 -> AMAN (> ROP 29)
        $this->assertEquals('stok_aman', $this->service->tentukanKondisi(30, 22, 29));
        $mkp->update(['stok' => 30]);
        $this->assertEquals('aman', $mkp->fresh()->status_stok);

        // Titik uji 3: Stok 29 -> MENIPIS (stok == ROP 29)
        $this->assertEquals('stok_warning', $this->service->tentukanKondisi(29, 22, 29));
        $mkp->update(['stok' => 29]);
        $this->assertEquals('warning', $mkp->fresh()->status_stok);
        $notif29 = $this->service->evaluasiStok($mkp);
        $this->assertEquals('stok_warning', $notif29->tipe);
        $this->assertStringContainsString('Reorder Point (29 Botol)', $notif29->pesan);

        // Titik uji 4: Stok 23 -> MENIPIS (SS 22 < 23 <= ROP 29)
        $this->assertEquals('stok_warning', $this->service->tentukanKondisi(23, 22, 29));
        $mkp->update(['stok' => 23]);
        $this->assertEquals('warning', $mkp->fresh()->status_stok);

        // Titik uji 5: Stok 22 -> KRITIS (stok == Safety Stock 22)
        $this->assertEquals('stok_kritis', $this->service->tentukanKondisi(22, 22, 29));
        $mkp->update(['stok' => 22]);
        $this->assertEquals('kritis', $mkp->fresh()->status_stok);
        $notif22 = $this->service->evaluasiStok($mkp);
        $this->assertEquals('stok_kritis', $notif22->tipe);
        $this->assertStringContainsString('Safety Stock (22 Botol)', $notif22->pesan);

        // Titik uji 6, 7, 8: Stok 15, 14, 13 -> KRITIS (0 < stok <= SS 22)
        // Titik uji 13 secara khusus membuktikan manual stok_minimum=13 tidak mengubah status
        foreach ([15, 14, 13] as $stokKritis) {
            $this->assertEquals('stok_kritis', $this->service->tentukanKondisi($stokKritis, 22, 29));
            $mkp->update(['stok' => $stokKritis]);
            $this->assertEquals('kritis', $mkp->fresh()->status_stok);
        }

        // Titik uji 9, 10: Stok 12, 1 -> KRITIS (0 < stok <= SS 22)
        foreach ([12, 1] as $stokKritis) {
            $this->assertEquals('stok_kritis', $this->service->tentukanKondisi($stokKritis, 22, 29));
            $mkp->update(['stok' => $stokKritis]);
            $this->assertEquals('kritis', $mkp->fresh()->status_stok);
        }

        // Titik uji 11: Stok 0 -> HABIS (stok == 0)
        $this->assertEquals('stok_habis', $this->service->tentukanKondisi(0, 22, 29));
        $mkp->update(['stok' => 0]);
        $this->assertEquals('habis', $mkp->fresh()->status_stok);
        $notif0 = $this->service->evaluasiStok($mkp);
        $this->assertEquals('stok_habis', $notif0->tipe);
        $this->assertStringContainsString('telah habis (0 Botol)', $notif0->pesan);
    }

    // 9. Transisi siklus stok: AMAN -> MENIPIS -> KRITIS -> HABIS -> AMAN (pemulihan)
    public function test_transisi_siklus_stok_menyelesaikan_notifikasi_lama_dan_idempoten(): void
    {
        $barang = $this->createBarang(['stok' => 50]);
        $this->setRop($barang, 25, 15);

        // 1. Kondisi Awal: AMAN (50 > 25)
        $this->assertNull($this->service->evaluasiStok($barang));
        $this->assertEquals(0, Notifikasi::where('barang_id', $barang->id)->count());

        // 2. Transisi ke MENIPIS (stok 20, 15 < 20 <= 25)
        $barang->update(['stok' => 20]);
        $notifWarning = $this->service->evaluasiStok($barang);
        $this->assertEquals('stok_warning', $notifWarning->tipe);
        $this->assertFalse($notifWarning->is_read);
        $this->assertEquals(1, Notifikasi::where('barang_id', $barang->id)->where('is_read', false)->count());

        // Uji Idempotensi pada MENIPIS: evaluasi berulang tidak menduplikasi baris notifikasi
        $notifWarning2 = $this->service->evaluasiStok($barang);
        $this->assertEquals($notifWarning->id, $notifWarning2->id);
        $this->assertEquals(1, Notifikasi::where('barang_id', $barang->id)->where('is_read', false)->count());

        // 3. Transisi ke KRITIS (stok 10, 0 < 10 <= 15)
        $barang->update(['stok' => 10]);
        $notifKritis = $this->service->evaluasiStok($barang);
        $this->assertEquals('stok_kritis', $notifKritis->tipe);
        // Notifikasi warning sebelumnya harus otomatis ditandai terbaca/superseded
        $this->assertTrue($notifWarning->fresh()->is_read);
        $this->assertNotNull($notifWarning->fresh()->read_at);
        // Hanya ada 1 notifikasi unread aktif
        $this->assertEquals(1, Notifikasi::where('barang_id', $barang->id)->where('is_read', false)->count());

        // 4. Transisi ke HABIS (stok 0)
        $barang->update(['stok' => 0]);
        $notifHabis = $this->service->evaluasiStok($barang);
        $this->assertEquals('stok_habis', $notifHabis->tipe);
        // Notifikasi kritis sebelumnya otomatis diselesaikan
        $this->assertTrue($notifKritis->fresh()->is_read);
        $this->assertEquals(1, Notifikasi::where('barang_id', $barang->id)->where('is_read', false)->count());

        // 5. Transisi Pemulihan ke AMAN (stok 45 > ROP 25)
        $barang->update(['stok' => 45]);
        $notifAman = $this->service->evaluasiStok($barang);
        $this->assertNotNull($notifAman);
        $this->assertEquals('stok_aman', $notifAman->tipe);
        // Notifikasi habis sebelumnya harus sudah terbaca
        $this->assertTrue($notifHabis->fresh()->is_read);
        // Notifikasi pemulihan stok aman menjadi notifikasi unread tunggal terkini
        $this->assertEquals(1, Notifikasi::where('barang_id', $barang->id)->where('is_read', false)->count());

        // Evaluasi ulang saat stok tetap aman tidak membuat notifikasi baru lagi
        $this->assertNull($this->service->evaluasiStok($barang));
        $this->assertEquals(1, Notifikasi::where('barang_id', $barang->id)->where('is_read', false)->count());
    }

    // 10. Transaksi barang keluar memicu evaluasi stok terbaru dan membuat notifikasi warning/kritis
    public function test_barang_keluar_memicu_evaluasi_notifikasi(): void
    {
        $barang = $this->createBarang(['stok' => 25, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        $response = $this->actingAs($this->admin)->post(route('barang-keluar.store'), [
            'no_transaksi' => 'BK-TEST-001',
            'tanggal_keluar' => now()->toDateString(),
            'tujuan' => 'Mitra Farmasi',
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 10], // Sisa stok: 15 (di bawah ROP 20)
            ],
        ]);

        $response->assertRedirect(route('barang-keluar.index'));
        $this->assertEquals(15, $barang->fresh()->stok);

        $this->assertDatabaseHas('notifikasi', [
            'barang_id' => $barang->id,
            'tipe' => 'stok_warning',
            'stok_saat_ini' => 15,
            'is_read' => false,
        ]);
    }

    // 11. Transaksi barang masuk dapat memulihkan kondisi stok dan membuat notifikasi stok aman
    public function test_barang_masuk_dapat_memulihkan_kondisi_stok(): void
    {
        $barang = $this->createBarang(['stok' => 8, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        // Buat notifikasi kritis awal
        $this->service->evaluasiStok($barang);
        $this->assertDatabaseHas('notifikasi', ['barang_id' => $barang->id, 'tipe' => 'stok_kritis', 'is_read' => false]);

        // Simpan transaksi barang masuk +30 botol (total stok: 38 > ROP 20)
        $response = $this->actingAs($this->admin)->post(route('barang-masuk.store'), [
            'no_transaksi' => 'BM-TEST-001',
            'supplier_id' => $this->supplier->id,
            'tanggal_masuk' => now()->toDateString(),
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 30, 'harga' => 15000],
            ],
        ]);

        $response->assertRedirect(route('barang-masuk.index'));
        $this->assertEquals(38, $barang->fresh()->stok);

        // Notifikasi kritis lama harus ditandai sebagai dibaca/diselesaikan
        $this->assertDatabaseHas('notifikasi', [
            'barang_id' => $barang->id,
            'tipe' => 'stok_kritis',
            'is_read' => true,
        ]);

        // Harus tercipta notifikasi stok aman
        $this->assertDatabaseHas('notifikasi', [
            'barang_id' => $barang->id,
            'tipe' => 'stok_aman',
            'stok_saat_ini' => 38,
            'is_read' => false,
        ]);
    }

    // 12. Perubahan ROP memicu evaluasi ulang notifikasi
    public function test_perubahan_rop_memicu_evaluasi_ulang(): void
    {
        $barang = $this->createBarang(['stok' => 25, 'stok_minimum' => 10]);
        // ROP awal 20 (stok 25 masih aman)
        $this->setRop($barang, 20, 10);
        $this->service->evaluasiStok($barang);
        $this->assertEquals(0, Notifikasi::count());

        // Update ROP menjadi 30 melalui pengendalian-persediaan.store
        $response = $this->actingAs($this->admin)->post(route('pengendalian-persediaan.store'), [
            'barang_id' => $barang->id,
            'tahun' => 2026,
            'bulan' => 9,
            'service_level' => 95,
            'z_score' => 1.65,
            'lead_time' => 7,
            'permintaan_harian' => 1.5,
            'standar_deviasi' => 2.0,
            'safety_stock' => 10,
            'reorder_point' => 30, // ROP baru 30 > stok 25
            'stok_saat_ini' => 25,
            'status_stok' => 'warning',
        ]);

        $response->assertSessionHas('success');

        // Notifikasi warning harus otomatis muncul
        $this->assertDatabaseHas('notifikasi', [
            'barang_id' => $barang->id,
            'tipe' => 'stok_warning',
            'stok_saat_ini' => 25,
            'is_read' => false,
        ]);
    }

    // 13. Transaksi gagal atau di-rollback tidak meninggalkan notifikasi yang tidak konsisten
    public function test_transaksi_rollback_tidak_meninggalkan_notifikasi(): void
    {
        $barang = $this->createBarang(['stok' => 25, 'stok_minimum' => 10]);
        $this->setRop($barang, 20, 10);

        try {
            DB::transaction(function () use ($barang) {
                $barang->decrement('stok', 15); // Stok jadi 10
                $this->service->evaluasiStok($barang);
                throw new \Exception('Simulasi kegagalan transaksi sistem');
            });
        } catch (\Exception $e) {
            // Ditangani secara terisolasi
        }

        // Karena transaksi di-rollback, stok tetap 25 dan notifikasi 0
        $this->assertEquals(25, $barang->fresh()->stok);
        $this->assertEquals(0, Notifikasi::count());
    }

    // 14. Badge menghitung jumlah notifikasi belum dibaca dengan benar di view layout
    public function test_badge_menghitung_jumlah_notifikasi_belum_dibaca(): void
    {
        $barang = $this->createBarang();

        Notifikasi::create([
            'barang_id' => $barang->id,
            'tipe' => 'stok_kritis',
            'judul' => 'Test Kritis 1',
            'pesan' => 'Pesan 1',
            'stok_saat_ini' => 5,
            'is_read' => false,
        ]);

        Notifikasi::create([
            'barang_id' => $barang->id,
            'tipe' => 'stok_warning',
            'judul' => 'Test Warning 2',
            'pesan' => 'Pesan 2',
            'stok_saat_ini' => 15,
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('2 Baru');
    }

    // 15. Dropdown hanya menampilkan maksimal lima notifikasi terbaru
    public function test_dropdown_membatasi_maksimal_lima_notifikasi_terbaru(): void
    {
        $barang = $this->createBarang();

        for ($i = 1; $i <= 8; $i++) {
            Notifikasi::create([
                'barang_id' => $barang->id,
                'tipe' => 'stok_kritis',
                'judul' => "Notifikasi Uji Ke-{$i}",
                'pesan' => "Pesan uji {$i}",
                'stok_saat_ini' => $i,
                'is_read' => false,
            ]);
        }

        $this->assertEquals(8, Notifikasi::count());

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();

        // Notifikasi terbaru (ke-8 sampai ke-4) harus terlihat di dropdown
        $response->assertSee('Notifikasi Uji Ke-8');
        $response->assertSee('Notifikasi Uji Ke-7');
        $response->assertSee('Notifikasi Uji Ke-6');
        $response->assertSee('Notifikasi Uji Ke-5');
        $response->assertSee('Notifikasi Uji Ke-4');
        // Notifikasi lama (ke-1) tidak boleh tampil di dropdown 5 terbaru
        $response->assertDontSee('Notifikasi Uji Ke-1');
    }

    // 16. Notifikasi yang sudah dibaca tidak lagi dihitung sebagai belum dibaca
    public function test_menandai_notifikasi_sebagai_dibaca(): void
    {
        $barang = $this->createBarang();

        $notif = Notifikasi::create([
            'barang_id' => $barang->id,
            'tipe' => 'stok_kritis',
            'judul' => 'Notif Uji Dibaca',
            'pesan' => 'Pesan uji',
            'stok_saat_ini' => 5,
            'is_read' => false,
        ]);

        $this->assertEquals(1, Notifikasi::where('is_read', false)->count());

        $response = $this->actingAs($this->admin)->post(route('notifikasi.read', $notif->id));
        $response->assertRedirect();

        $this->assertTrue($notif->fresh()->is_read);
        $this->assertEquals(0, Notifikasi::where('is_read', false)->count());
    }

    // 17. Pengguna unauthenticated / tanpa hak akses tidak dapat menandai notifikasi sebagai dibaca
    public function test_pengguna_unauthenticated_tidak_dapat_menandai_notifikasi_dibaca(): void
    {
        $barang = $this->createBarang();

        $notif = Notifikasi::create([
            'barang_id' => $barang->id,
            'tipe' => 'stok_kritis',
            'judul' => 'Notif Tamu',
            'pesan' => 'Pesan',
            'stok_saat_ini' => 5,
            'is_read' => false,
        ]);

        // Request tanpa login harus diarahkan ke login
        $response = $this->post(route('notifikasi.read', $notif->id));
        $response->assertRedirect(route('login'));

        $this->assertFalse($notif->fresh()->is_read);
    }

    // 18. Kondisi ketika belum ada notifikasi tidak menyebabkan error
    public function test_kondisi_tanpa_notifikasi_tidak_menyebabkan_error(): void
    {
        $this->assertEquals(0, Notifikasi::count());

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Belum Ada Notifikasi');
    }

    // 19. Menandai semua notifikasi sekaligus sebagai dibaca (markAllAsRead)
    public function test_mark_all_as_read_berhasil_menandai_seluruh_notifikasi(): void
    {
        $barang = $this->createBarang();

        Notifikasi::create(['barang_id' => $barang->id, 'tipe' => 'stok_kritis', 'judul' => 'N1', 'pesan' => 'P1', 'stok_saat_ini' => 5, 'is_read' => false]);
        Notifikasi::create(['barang_id' => $barang->id, 'tipe' => 'stok_warning', 'judul' => 'N2', 'pesan' => 'P2', 'stok_saat_ini' => 15, 'is_read' => false]);

        $this->assertEquals(2, Notifikasi::where('is_read', false)->count());

        $response = $this->actingAs($this->admin)->post(route('notifikasi.read-all'));
        $response->assertRedirect();

        $this->assertEquals(0, Notifikasi::where('is_read', false)->count());
    }

    // 20. Halaman detail produk (barang.show) dapat diakses dengan sukses dari tautan notifikasi
    public function test_detail_produk_bisa_dibuka_dari_notifikasi(): void
    {
        $barang = $this->createBarang();
        $this->setRop($barang, 25, 12);

        $response = $this->actingAs($this->admin)->get(route('barang.show', $barang->id));
        $response->assertOk();
        $response->assertSee($barang->nama_barang);
        $response->assertSee($barang->kode_barang);
        $response->assertSee('Reorder Point (ROP)');
        $response->assertSee('Safety Stock (SS)');
    }
}
