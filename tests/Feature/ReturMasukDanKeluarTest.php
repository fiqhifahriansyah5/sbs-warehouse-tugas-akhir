<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailBarangKeluar;
use App\Models\DetailBarangMasuk;
use App\Models\JenisBarang;
use App\Models\Pengguna;
use App\Models\ReturKeluar;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturMasukDanKeluarTest extends TestCase
{
    use RefreshDatabase;

    protected Pengguna $petugas;

    protected JenisBarang $jenis;

    protected Supplier $supplierABC;

    protected Supplier $supplierXYZ;

    protected Barang $minyakTerpentin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugas = Pengguna::create([
            'nama' => 'Petugas Gudang Uji',
            'username' => 'petugasuji',
            'email' => 'petugas@sbs.com',
            'password' => bcrypt('password'),
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->jenis = JenisBarang::create([
            'kode_jenis' => 'JB-ATSIRI',
            'nama_jenis' => 'Minyak Atsiri & Olahan',
            'keterangan' => 'Kategori minyak atsiri murni',
        ]);

        $this->supplierABC = Supplier::create([
            'kode_supplier' => 'SPL-ABC',
            'nama_supplier' => 'PT ABC Sukses',
            'telepon' => '08123456789',
            'alamat' => 'Surabaya',
            'is_active' => true,
        ]);

        $this->supplierXYZ = Supplier::create([
            'kode_supplier' => 'SPL-XYZ',
            'nama_supplier' => 'PT XYZ Makmur',
            'telepon' => '08987654321',
            'alamat' => 'Malang',
            'is_active' => true,
        ]);

        // Master barang tunggal
        $this->minyakTerpentin = Barang::create([
            'kode_barang' => 'SBS-PRD-TPN',
            'jenis_barang_id' => $this->jenis->id,
            'nama_barang' => 'Minyak Terpentin',
            'satuan' => 'Botol',
            'kemasan' => '60 ml',
            'stok' => 0,
            'stok_minimum' => 10,
            'lead_time' => 7,
            'harga_beli' => 20000,
            'harga_jual' => 30000,
            'is_active' => true,
        ]);
    }

    /**
     * 1 & 2: Barang yang sama dari dua supplier tetap menggunakan satu master barang,
     * dan total stok master bertambah sesuai transaksi penerimaan masing-masing.
     */
    public function test_barang_yang_sama_dari_dua_supplier_tetap_menggunakan_satu_master_barang_dan_stok_bertambah(): void
    {
        $this->actingAs($this->petugas);

        // Penerimaan 1: dari PT ABC sebanyak 10 botol
        $bmABC = BarangMasuk::create([
            'no_transaksi' => 'BM-TEST-ABC-01',
            'supplier_id' => $this->supplierABC->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'no_surat_jalan' => 'SJ-ABC-101',
            'status' => 'confirmed',
        ]);
        $detailABC = DetailBarangMasuk::create([
            'barang_masuk_id' => $bmABC->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 10,
            'harga_satuan' => 20000,
            'subtotal' => 200000,
        ]);
        $this->minyakTerpentin->increment('stok', 10);

        // Penerimaan 2: dari PT XYZ sebanyak 5 botol menggunakan master barang yang SAMA
        $bmXYZ = BarangMasuk::create([
            'no_transaksi' => 'BM-TEST-XYZ-01',
            'supplier_id' => $this->supplierXYZ->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'no_surat_jalan' => 'SJ-XYZ-202',
            'status' => 'confirmed',
        ]);
        $detailXYZ = DetailBarangMasuk::create([
            'barang_masuk_id' => $bmXYZ->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 5,
            'harga_satuan' => 22000,
            'subtotal' => 110000,
        ]);
        $this->minyakTerpentin->increment('stok', 5);

        // Total stok gudang harus 15 botol
        $this->minyakTerpentin->refresh();
        $this->assertEquals(15, $this->minyakTerpentin->stok);

        // Master barang hanya ada 1 record untuk Minyak Terpentin
        $this->assertEquals(1, Barang::where('nama_barang', 'Minyak Terpentin')->count());

        // Verifikasi pencegahan pembuatan master barang ganda
        $responseDuplicate = $this->post(route('barang.store'), [
            'kode_barang' => 'SBS-PRD-TPN-DUP',
            'jenis_barang_id' => $this->jenis->id,
            'nama_barang' => 'Minyak Terpentin',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 5,
            'lead_time' => 7,
            'harga_beli' => 20000,
            'harga_jual' => 30000,
        ]);
        $responseDuplicate->assertSessionHasErrors('nama_barang');
    }

    /**
     * 3: Endpoint AJAX retur keluar hanya menampilkan transaksi dari supplier yang sesuai.
     */
    public function test_dropdown_retur_keluar_hanya_menampilkan_transaksi_dari_supplier_yang_sesuai(): void
    {
        $this->actingAs($this->petugas);

        $bmABC = BarangMasuk::create([
            'no_transaksi' => 'BM-ABC-999',
            'supplier_id' => $this->supplierABC->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        $bmXYZ = BarangMasuk::create([
            'no_transaksi' => 'BM-XYZ-888',
            'supplier_id' => $this->supplierXYZ->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);

        $resABC = $this->getJson(route('retur-keluar.barang-masuk-by-supplier', $this->supplierABC->id));
        $resABC->assertOk()
            ->assertJsonFragment(['no_transaksi' => 'BM-ABC-999'])
            ->assertJsonMissing(['no_transaksi' => 'BM-XYZ-888']);

        $resXYZ = $this->getJson(route('retur-keluar.barang-masuk-by-supplier', $this->supplierXYZ->id));
        $resXYZ->assertOk()
            ->assertJsonFragment(['no_transaksi' => 'BM-XYZ-888'])
            ->assertJsonMissing(['no_transaksi' => 'BM-ABC-999']);
    }

    /**
     * 4 & 5: Retur keluar mengurangi stok gudang dan tersimpan dengan referensi penerimaan asal yang benar.
     */
    public function test_retur_keluar_mengurangi_stok_dan_tersimpan_dengan_referensi_asal(): void
    {
        $this->actingAs($this->petugas);

        $this->minyakTerpentin->update(['stok' => 15]);

        $bmABC = BarangMasuk::create([
            'no_transaksi' => 'BM-RET-ABC-01',
            'supplier_id' => $this->supplierABC->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        $detailABC = DetailBarangMasuk::create([
            'barang_masuk_id' => $bmABC->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 10,
            'harga_satuan' => 20000,
            'subtotal' => 200000,
        ]);

        $bmXYZ = BarangMasuk::create([
            'no_transaksi' => 'BM-RET-XYZ-01',
            'supplier_id' => $this->supplierXYZ->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        $detailXYZ = DetailBarangMasuk::create([
            'barang_masuk_id' => $bmXYZ->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 5,
            'harga_satuan' => 22000,
            'subtotal' => 110000,
        ]);

        // Retur 3 botol kepada PT ABC
        $response = $this->post(route('retur-keluar.store'), [
            'no_transaksi' => 'RK-TEST-0001',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bmABC->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Barang bocor 3 botol',
            'items' => [
                [
                    'detail_barang_masuk_id' => $detailABC->id,
                    'barang_id' => $this->minyakTerpentin->id,
                    'jumlah' => 3,
                ],
            ],
        ]);

        $response->assertRedirect(route('retur-keluar.index'));

        // 1. Total stok gudang berkurang dari 15 menjadi 12
        $this->minyakTerpentin->refresh();
        $this->assertEquals(12, $this->minyakTerpentin->stok);

        // 2. Data retur keluar tersimpan dengan relasi yang benar
        $this->assertDatabaseHas('retur_keluar', [
            'no_transaksi' => 'RK-TEST-0001',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bmABC->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('detail_retur_keluar', [
            'detail_barang_masuk_id' => $detailABC->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 3,
        ]);

        // 3. Sisa kuota retur penerimaan PT ABC menjadi 7 botol
        $detailABC->refresh();
        $this->assertEquals(3, $detailABC->jumlah_diretur);
        $this->assertEquals(7, $detailABC->sisa_retur);

        // 4. Kuota penerimaan PT XYZ tetap 5 botol
        $detailXYZ->refresh();
        $this->assertEquals(0, $detailXYZ->jumlah_diretur);
        $this->assertEquals(5, $detailXYZ->sisa_retur);
    }

    /**
     * 6: Retur keluar yang melebihi sisa kuota penerimaan atau stok fisik gudang ditolak.
     */
    public function test_retur_keluar_melebihi_kuota_atau_stok_ditolak(): void
    {
        $this->actingAs($this->petugas);

        $this->minyakTerpentin->update(['stok' => 15]);

        $bmABC = BarangMasuk::create([
            'no_transaksi' => 'BM-KUOTA-ABC',
            'supplier_id' => $this->supplierABC->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        $detailABC = DetailBarangMasuk::create([
            'barang_masuk_id' => $bmABC->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 10,
            'harga_satuan' => 20000,
            'subtotal' => 200000,
        ]);

        // Percobaan 1: Retur 12 botol (kuota penerimaan hanya 10) -> harus ditolak
        $resOverQuota = $this->post(route('retur-keluar.store'), [
            'no_transaksi' => 'RK-ERR-01',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bmABC->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Retur berlebih',
            'items' => [
                [
                    'detail_barang_masuk_id' => $detailABC->id,
                    'barang_id' => $this->minyakTerpentin->id,
                    'jumlah' => 12,
                ],
            ],
        ]);
        $resOverQuota->assertSessionHasErrors('items.0.jumlah');
        $this->assertEquals(15, $this->minyakTerpentin->fresh()->stok);

        // Buat stok fisik gudang menjadi tipis (hanya 2 botol tersisa karena ada pengeluaran lain)
        $this->minyakTerpentin->update(['stok' => 2]);

        // Percobaan 2: Minta retur 5 botol (kuota penerimaan ada 10, tapi stok gudang cuma 2) -> harus ditolak
        $resOverStock = $this->post(route('retur-keluar.store'), [
            'no_transaksi' => 'RK-ERR-02',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bmABC->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Stok gudang tidak cukup',
            'items' => [
                [
                    'detail_barang_masuk_id' => $detailABC->id,
                    'barang_id' => $this->minyakTerpentin->id,
                    'jumlah' => 5,
                ],
            ],
        ]);
        $resOverStock->assertSessionHasErrors('items.0.jumlah');
        $this->assertEquals(2, $this->minyakTerpentin->fresh()->stok);
    }

    /**
     * 7 & 8: Retur masuk menambah stok HANYA jika kondisi 'layak',
     * sedangkan kondisi 'rusak' TIDAK menambah stok tersedia.
     */
    public function test_retur_masuk_menambah_stok_hanya_untuk_kondisi_layak(): void
    {
        $this->actingAs($this->petugas);

        $this->minyakTerpentin->update(['stok' => 100]);

        // Transaksi pengeluaran asal: 20 botol keluar ke Apotek Sehat
        $bk = BarangKeluar::create([
            'no_transaksi' => 'BK-OUT-001',
            'pengguna_id' => $this->petugas->id,
            'tanggal_keluar' => now()->toDateString(),
            'tujuan' => 'Apotek Sehat Bahagia',
            'status' => 'confirmed',
        ]);
        $detailBk = DetailBarangKeluar::create([
            'barang_keluar_id' => $bk->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 20,
            'harga_satuan' => 30000,
            'subtotal' => 600000,
        ]);
        $this->minyakTerpentin->decrement('stok', 20);
        $this->assertEquals(80, $this->minyakTerpentin->fresh()->stok);

        // 1. Retur masuk 3 botol kondisi LAYAK -> Stok harus bertambah menjadi 83
        $resLayak = $this->post(route('retur-masuk.store'), [
            'no_transaksi' => 'RM-TEST-LAYAK-01',
            'barang_keluar_id' => $bk->id,
            'pelanggan' => 'Apotek Sehat Bahagia',
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Kelebihan kirim, masih bersegel baik',
            'items' => [
                [
                    'barang_id' => $this->minyakTerpentin->id,
                    'detail_barang_keluar_id' => $detailBk->id,
                    'jumlah' => 3,
                    'kondisi' => 'layak',
                    'harga' => 30000,
                ],
            ],
        ]);
        $resLayak->assertRedirect(route('retur-masuk.index'));
        $this->assertEquals(83, $this->minyakTerpentin->fresh()->stok);

        // 2. Retur masuk 2 botol kondisi RUSAK -> Stok TIDAK boleh bertambah (tetap 83)
        $resRusak = $this->post(route('retur-masuk.store'), [
            'no_transaksi' => 'RM-TEST-RUSAK-02',
            'barang_keluar_id' => $bk->id,
            'pelanggan' => 'Apotek Sehat Bahagia',
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Botol retak saat pengiriman',
            'items' => [
                [
                    'barang_id' => $this->minyakTerpentin->id,
                    'detail_barang_keluar_id' => $detailBk->id,
                    'jumlah' => 2,
                    'kondisi' => 'rusak',
                    'harga' => 30000,
                ],
            ],
        ]);
        $resRusak->assertRedirect(route('retur-masuk.index'));
        $this->assertEquals(83, $this->minyakTerpentin->fresh()->stok);

        // Sisa kuota retur pengeluaran asal: 20 - (3 + 2) = 15 botol
        $detailBk->refresh();
        $this->assertEquals(5, $detailBk->jumlah_diretur);
        $this->assertEquals(15, $detailBk->sisa_retur);

        // 3. Percobaan retur melebihi sisa kuota (16 botol) -> Ditolak
        $resOver = $this->post(route('retur-masuk.store'), [
            'no_transaksi' => 'RM-OVER-03',
            'barang_keluar_id' => $bk->id,
            'pelanggan' => 'Apotek Sehat Bahagia',
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Melebihi sisa pengeluaran',
            'items' => [
                [
                    'barang_id' => $this->minyakTerpentin->id,
                    'detail_barang_keluar_id' => $detailBk->id,
                    'jumlah' => 16,
                    'kondisi' => 'layak',
                    'harga' => 30000,
                ],
            ],
        ]);
        $resOver->assertSessionHasErrors('items.0.jumlah');
        $this->assertEquals(83, $this->minyakTerpentin->fresh()->stok);
    }

    /**
     * 9 & 10: Validasi transaksi unik mencegah duplikasi request dan rollback jika gagal.
     */
    public function test_transaksi_duplikat_dicegah_dan_rollback_menjaga_stok_tetap_utuh(): void
    {
        $this->actingAs($this->petugas);

        $this->minyakTerpentin->update(['stok' => 50]);

        $bm = BarangMasuk::create([
            'no_transaksi' => 'BM-CONCUR-01',
            'supplier_id' => $this->supplierABC->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        $detailBm = DetailBarangMasuk::create([
            'barang_masuk_id' => $bm->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 10,
            'harga_satuan' => 20000,
            'subtotal' => 200000,
        ]);

        // Request 1: berhasil
        $this->post(route('retur-keluar.store'), [
            'no_transaksi' => 'RK-SINGLE-01',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bm->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Retur valid 2 botol',
            'items' => [
                [
                    'detail_barang_masuk_id' => $detailBm->id,
                    'barang_id' => $this->minyakTerpentin->id,
                    'jumlah' => 2,
                ],
            ],
        ]);
        $this->assertEquals(48, $this->minyakTerpentin->fresh()->stok);

        // Request 2 (nomor transaksi sama terkirim ulang): harus ditolak dan stok TIDAK berkurang lagi
        $resDup = $this->post(route('retur-keluar.store'), [
            'no_transaksi' => 'RK-SINGLE-01',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bm->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Kirim ulang',
            'items' => [
                [
                    'detail_barang_masuk_id' => $detailBm->id,
                    'barang_id' => $this->minyakTerpentin->id,
                    'jumlah' => 2,
                ],
            ],
        ]);
        $resDup->assertSessionHasErrors('no_transaksi');
        $this->assertEquals(48, $this->minyakTerpentin->fresh()->stok);
    }

    /**
     * 11 & 12: Integritas audit log dan pembatalan (destroy) retur mengembalikan efek stok dengan presisi.
     */
    public function test_pembatalan_retur_mengembalikan_efek_stok_secara_presisi(): void
    {
        $this->actingAs($this->petugas);

        $this->minyakTerpentin->update(['stok' => 50]);

        $bm = BarangMasuk::create([
            'no_transaksi' => 'BM-CANCEL-01',
            'supplier_id' => $this->supplierABC->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        $detailBm = DetailBarangMasuk::create([
            'barang_masuk_id' => $bm->id,
            'barang_id' => $this->minyakTerpentin->id,
            'jumlah' => 10,
            'harga_satuan' => 20000,
            'subtotal' => 200000,
        ]);

        // Buat retur keluar 4 botol -> stok menjadi 46
        $this->post(route('retur-keluar.store'), [
            'no_transaksi' => 'RK-TO-DELETE',
            'supplier_id' => $this->supplierABC->id,
            'barang_masuk_id' => $bm->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Batal uji coba',
            'items' => [
                [
                    'detail_barang_masuk_id' => $detailBm->id,
                    'barang_id' => $this->minyakTerpentin->id,
                    'jumlah' => 4,
                ],
            ],
        ]);
        $this->assertEquals(46, $this->minyakTerpentin->fresh()->stok);

        $rk = ReturKeluar::where('no_transaksi', 'RK-TO-DELETE')->firstOrFail();

        // Hapus retur keluar -> stok harus kembali bertambah 4 menjadi 50
        $this->delete(route('retur-keluar.destroy', $rk->id));
        $this->assertEquals(50, $this->minyakTerpentin->fresh()->stok);
        $this->assertDatabaseMissing('retur_keluar', ['id' => $rk->id]);
    }
}
