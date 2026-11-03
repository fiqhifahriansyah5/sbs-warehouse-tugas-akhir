<?php

namespace Tests\Feature;

use App\Models\Adjustment;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailAdjustment;
use App\Models\DetailBarangKeluar;
use App\Models\DetailBarangMasuk;
use App\Models\DetailReturKeluar;
use App\Models\DetailReturMasuk;
use App\Models\JenisBarang;
use App\Models\Pengguna;
use App\Models\ReturKeluar;
use App\Models\ReturMasuk;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TabelTransaksiRincianBarangTest extends TestCase
{
    use RefreshDatabase;

    protected Pengguna $petugas;

    protected JenisBarang $jenis;

    protected Supplier $supplier;

    protected Barang $barangA;

    protected Barang $barangB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugas = Pengguna::create([
            'nama' => 'Petugas SBS Tester',
            'username' => 'petugastest',
            'email' => 'petugas@sbs.com',
            'password' => bcrypt('password'),
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->jenis = JenisBarang::create([
            'kode_jenis' => 'JB-ATSIRI',
            'nama_jenis' => 'Minyak Atsiri',
            'keterangan' => 'Kategori minyak atsiri',
        ]);

        $this->supplier = Supplier::create([
            'kode_supplier' => 'SUP-001',
            'nama_supplier' => 'PT Sumber Atsiri Mandiri',
            'kontak' => '08123456789',
            'telepon' => '021-123456',
            'email' => 'kontak@sumberatsiri.com',
            'alamat' => 'Cilacap',
            'is_active' => true,
        ]);

        $this->barangA = Barang::create([
            'kode_barang' => 'MKP-001',
            'nama_barang' => 'Minyak Kayu Putih SBS',
            'jenis_barang_id' => $this->jenis->id,
            'satuan' => 'botol',
            'stok' => 50,
            'stok_minimum' => 10,
            'harga_beli' => 25000,
            'harga_jual' => 35000,
            'is_active' => true,
        ]);

        $this->barangB = Barang::create([
            'kode_barang' => 'MTL-002',
            'nama_barang' => 'Minyak Telon SBS',
            'jenis_barang_id' => $this->jenis->id,
            'satuan' => 'botol',
            'stok' => 40,
            'stok_minimum' => 10,
            'harga_beli' => 20000,
            'harga_jual' => 30000,
            'is_active' => true,
        ]);
    }

    public function test_barang_masuk_index_menampilkan_nama_barang_dan_jumlah_secara_langsung(): void
    {
        $bm = BarangMasuk::create([
            'no_transaksi' => 'BM-20261030-0001',
            'supplier_id' => $this->supplier->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'no_surat_jalan' => 'SJ-BM-101',
            'keterangan' => 'Penerimaan batch 1',
            'status' => 'confirmed',
        ]);

        DetailBarangMasuk::create([
            'barang_masuk_id' => $bm->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 25,
            'harga_satuan' => 25000,
            'subtotal' => 625000,
        ]);

        $response = $this->actingAs($this->petugas)->get(route('barang-masuk.index'));

        $response->assertStatus(200);
        $response->assertSee('BM-20261030-0001');
        $response->assertSee('PT Sumber Atsiri Mandiri');
        $response->assertSee('Minyak Kayu Putih SBS');
        $response->assertSee('+25 botol');
        $response->assertDontSee('1 Macam Produk');
    }

    public function test_barang_keluar_index_menampilkan_nama_barang_dan_jumlah_secara_langsung(): void
    {
        $bk = BarangKeluar::create([
            'no_transaksi' => 'BK-20261030-0001',
            'tujuan' => 'Apotek Sehat Barokah',
            'pengguna_id' => $this->petugas->id,
            'tanggal_keluar' => now()->toDateString(),
            'no_surat_jalan' => 'SJ-BK-201',
            'keterangan' => 'Distribusi rutin',
            'status' => 'confirmed',
        ]);

        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 12,
            'harga_satuan' => 35000,
            'subtotal' => 420000,
        ]);

        $response = $this->actingAs($this->petugas)->get(route('barang-keluar.index'));

        $response->assertStatus(200);
        $response->assertSee('BK-20261030-0001');
        $response->assertSee('Apotek Sehat Barokah');
        $response->assertSee('Minyak Kayu Putih SBS');
        $response->assertSee('-12 botol');
        $response->assertDontSee('1 Macam Produk');
    }

    public function test_retur_masuk_index_menampilkan_kondisi_dan_jumlah_barang(): void
    {
        $rm = ReturMasuk::create([
            'no_transaksi' => 'RM-20261030-0001',
            'pelanggan' => 'Toko Herbal Farma',
            'pengguna_id' => $this->petugas->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Segel rusak saat ekspedisi',
            'status' => 'confirmed',
        ]);

        DetailReturMasuk::create([
            'retur_masuk_id' => $rm->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 5,
            'kondisi' => 'layak',
            'layak_masuk_stok' => true,
            'harga_satuan' => 35000,
            'subtotal' => 175000,
        ]);

        DetailReturMasuk::create([
            'retur_masuk_id' => $rm->id,
            'barang_id' => $this->barangB->id,
            'jumlah' => 3,
            'kondisi' => 'rusak',
            'layak_masuk_stok' => false,
            'harga_satuan' => 30000,
            'subtotal' => 90000,
        ]);

        $response = $this->actingAs($this->petugas)->get(route('retur-masuk.index'));

        $response->assertStatus(200);
        $response->assertSee('RM-20261030-0001');
        $response->assertSee('Toko Herbal Farma');
        $response->assertSee('Minyak Kayu Putih SBS');
        $response->assertSee('5 botol');
        $response->assertSee('Layak');
        $response->assertSee('Minyak Telon SBS');
        $response->assertSee('3 botol');
        $response->assertSee('Rusak');
        $response->assertSee('Petugas SBS Tester');
    }

    public function test_retur_keluar_index_menampilkan_supplier_asal_dan_rincian_barang(): void
    {
        $bm = BarangMasuk::create([
            'no_transaksi' => 'BM-20261030-0002',
            'supplier_id' => $this->supplier->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);

        $rk = ReturKeluar::create([
            'no_transaksi' => 'RK-20261030-0001',
            'supplier_id' => $this->supplier->id,
            'barang_masuk_id' => $bm->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_retur' => now()->toDateString(),
            'alasan' => 'Warna tidak seragam',
            'status' => 'confirmed',
        ]);

        DetailReturKeluar::create([
            'retur_keluar_id' => $rk->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 4,
            'harga_satuan' => 25000,
            'subtotal' => 100000,
        ]);

        $response = $this->actingAs($this->petugas)->get(route('retur-keluar.index'));

        $response->assertStatus(200);
        $response->assertSee('RK-20261030-0001');
        $response->assertSee('PT Sumber Atsiri Mandiri');
        $response->assertSee('BM-20261030-0002');
        $response->assertSee('Minyak Kayu Putih SBS');
        $response->assertSee('-4 botol');
        $response->assertSee('Petugas SBS Tester');
    }

    public function test_adjustment_index_menampilkan_stok_sebelum_dan_sesudah(): void
    {
        $adj = Adjustment::create([
            'no_transaksi' => 'ADJ-20261030-0001',
            'pengguna_id' => $this->petugas->id,
            'tanggal_adjustment' => now()->toDateString(),
            'jenis' => 'penambahan',
            'alasan' => 'Ditemukan selisih fisik lebih banyak',
            'status' => 'confirmed',
        ]);

        DetailAdjustment::create([
            'adjustment_id' => $adj->id,
            'barang_id' => $this->barangA->id,
            'stok_sebelum' => 50,
            'jumlah' => 5,
            'stok_sesudah' => 55,
            'harga_satuan' => 25000,
            'subtotal' => 125000,
        ]);

        $response = $this->actingAs($this->petugas)->get(route('adjustment.index'));

        $response->assertStatus(200);
        $response->assertSee('ADJ-20261030-0001');
        $response->assertSee('Penambahan');
        $response->assertSee('Minyak Kayu Putih SBS');
        $response->assertSee('+5 botol');
        $response->assertSee('50');
        $response->assertSee('55');
        $response->assertSee('Ditemukan selisih fisik lebih banyak');
        $response->assertSee('Petugas SBS Tester');
    }

    public function test_pencarian_berdasarkan_nama_barang_pada_tabel_transaksi(): void
    {
        // 1. Barang Masuk
        $bm = BarangMasuk::create([
            'no_transaksi' => 'BM-20261030-0099',
            'supplier_id' => $this->supplier->id,
            'pengguna_id' => $this->petugas->id,
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        DetailBarangMasuk::create([
            'barang_masuk_id' => $bm->id,
            'barang_id' => $this->barangA->id,
            'jumlah' => 10,
            'harga_satuan' => 25000,
            'subtotal' => 250000,
        ]);

        $resMasuk = $this->actingAs($this->petugas)->get(route('barang-masuk.index', ['search' => 'Kayu Putih']));
        $resMasuk->assertStatus(200);
        $resMasuk->assertSee('BM-20261030-0099');

        // 2. Barang Keluar
        $bk = BarangKeluar::create([
            'no_transaksi' => 'BK-20261030-0099',
            'tujuan' => 'Klinik Medika',
            'pengguna_id' => $this->petugas->id,
            'tanggal_keluar' => now()->toDateString(),
            'status' => 'confirmed',
        ]);
        DetailBarangKeluar::create([
            'barang_keluar_id' => $bk->id,
            'barang_id' => $this->barangB->id,
            'jumlah' => 8,
            'harga_satuan' => 30000,
            'subtotal' => 240000,
        ]);

        $resKeluar = $this->actingAs($this->petugas)->get(route('barang-keluar.index', ['search' => 'Telon']));
        $resKeluar->assertStatus(200);
        $resKeluar->assertSee('BK-20261030-0099');
    }
}
