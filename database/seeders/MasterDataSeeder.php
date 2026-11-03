<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // =============================================
        // JENIS BARANG (Kategori Produk)
        // =============================================
        $kategori = [
            ['kode_jenis' => 'MKP', 'nama_jenis' => 'Minyak Kayu Putih', 'keterangan' => 'Minyak atsiri dari daun kayu putih (Melaleuca leucadendra)'],
            ['kode_jenis' => 'MSR', 'nama_jenis' => 'Minyak Sereh', 'keterangan' => 'Minyak atsiri dari tanaman sereh wangi (Cymbopogon nardus)'],
            ['kode_jenis' => 'MGD', 'nama_jenis' => 'Minyak Gandapura', 'keterangan' => 'Minyak atsiri gandapura (Gaultheria fragrantissima)'],
            ['kode_jenis' => 'MTP', 'nama_jenis' => 'Minyak Terpentin', 'keterangan' => 'Minyak hasil distilasi getah pinus'],
            ['kode_jenis' => 'MAL', 'nama_jenis' => 'Minyak Akar Lawang', 'keterangan' => 'Minyak atsiri dari akar lawang (Cinnamomum culilawan)'],
            ['kode_jenis' => 'MCR', 'nama_jenis' => 'Minyak Cengkeh', 'keterangan' => 'Minyak atsiri dari bunga dan daun cengkeh (Syzygium aromaticum)'],
        ];

        foreach ($kategori as $item) {
            JenisBarang::firstOrCreate(['kode_jenis' => $item['kode_jenis']], $item);
        }

        // =============================================
        // SUPPLIER
        // =============================================
        $suppliers = [
            [
                'kode_supplier' => 'SUP-001',
                'nama_supplier' => 'PT. Atsiri Indonesia',
                'kontak_person' => 'Bapak Hendra',
                'telepon' => '021-5551234',
                'email' => 'purchase@atsiri-indo.co.id',
                'alamat' => 'Jl. Industri Raya No. 45, Tangerang, Banten',
            ],
            [
                'kode_supplier' => 'SUP-002',
                'nama_supplier' => 'CV. Minyak Nusantara',
                'kontak_person' => 'Ibu Sari Dewi',
                'telepon' => '0274-889900',
                'email' => 'order@minyaknusantara.com',
                'alamat' => 'Jl. Magelang KM 12, Yogyakarta',
            ],
            [
                'kode_supplier' => 'SUP-003',
                'nama_supplier' => 'UD. Herbal Sejahtera',
                'kontak_person' => 'Pak Bambang',
                'telepon' => '0341-776655',
                'email' => 'herbal.sejahtera@gmail.com',
                'alamat' => 'Jl. Semeru No. 8, Malang, Jawa Timur',
            ],
            [
                'kode_supplier' => 'SUP-004',
                'nama_supplier' => 'PT. Distilasi Prima',
                'kontak_person' => 'Ibu Ratna',
                'telepon' => '022-4456789',
                'email' => 'sales@distilasi-prima.id',
                'alamat' => 'Kawasan Industri Bandung, Jawa Barat',
            ],
        ];

        foreach ($suppliers as $s) {
            Supplier::firstOrCreate(['kode_supplier' => $s['kode_supplier']], array_merge($s, ['is_active' => true]));
        }

        $sup1 = Supplier::where('kode_supplier', 'SUP-001')->first();
        $sup2 = Supplier::where('kode_supplier', 'SUP-002')->first();
        $sup3 = Supplier::where('kode_supplier', 'SUP-003')->first();
        $sup4 = Supplier::where('kode_supplier', 'SUP-004')->first();

        $mkp = JenisBarang::where('kode_jenis', 'MKP')->first();
        $msr = JenisBarang::where('kode_jenis', 'MSR')->first();
        $mgd = JenisBarang::where('kode_jenis', 'MGD')->first();
        $mtp = JenisBarang::where('kode_jenis', 'MTP')->first();
        $mal = JenisBarang::where('kode_jenis', 'MAL')->first();
        $mcr = JenisBarang::where('kode_jenis', 'MCR')->first();

        // =============================================
        // BARANG (Produk Minyak Herbal CV SBS)
        // =============================================
        $barangList = [
            // Minyak Kayu Putih
            [
                'kode_barang' => 'SBS-MKP-60',
                'jenis_barang_id' => $mkp->id,
                'nama_barang' => 'Minyak Kayu Putih Cap SBS 60ml',
                'satuan' => 'Botol',
                'kemasan' => '60 ml',
                'stok' => 850,
                'stok_minimum' => 100,
                'lead_time' => 7,
                'harga_beli' => 8500,
                'harga_jual' => 12500,
                'lokasi_rak' => 'A-01-01',
                'supplier_id' => $sup1->id,
                'harga_supplier' => 8500,
            ],
            [
                'kode_barang' => 'SBS-MKP-120',
                'jenis_barang_id' => $mkp->id,
                'nama_barang' => 'Minyak Kayu Putih Cap SBS 120ml',
                'satuan' => 'Botol',
                'kemasan' => '120 ml',
                'stok' => 620,
                'stok_minimum' => 80,
                'lead_time' => 7,
                'harga_beli' => 15000,
                'harga_jual' => 22000,
                'lokasi_rak' => 'A-01-02',
                'supplier_id' => $sup1->id,
                'harga_supplier' => 15000,
            ],
            [
                'kode_barang' => 'SBS-MKP-1L',
                'jenis_barang_id' => $mkp->id,
                'nama_barang' => 'Minyak Kayu Putih Curah 1 Liter (Jeriken)',
                'satuan' => 'Jeriken',
                'kemasan' => '1 Liter',
                'stok' => 230,
                'stok_minimum' => 50,
                'lead_time' => 10,
                'harga_beli' => 120000,
                'harga_jual' => 175000,
                'lokasi_rak' => 'A-02-01',
                'supplier_id' => $sup1->id,
                'harga_supplier' => 120000,
            ],
            // Minyak Sereh
            [
                'kode_barang' => 'SBS-MSR-60',
                'jenis_barang_id' => $msr->id,
                'nama_barang' => 'Minyak Sereh Cap SBS 60ml',
                'satuan' => 'Botol',
                'kemasan' => '60 ml',
                'stok' => 410,
                'stok_minimum' => 60,
                'lead_time' => 7,
                'harga_beli' => 7500,
                'harga_jual' => 11000,
                'lokasi_rak' => 'B-01-01',
                'supplier_id' => $sup2->id,
                'harga_supplier' => 7500,
            ],
            [
                'kode_barang' => 'SBS-MSR-1L',
                'jenis_barang_id' => $msr->id,
                'nama_barang' => 'Minyak Sereh Curah 1 Liter (Jeriken)',
                'satuan' => 'Jeriken',
                'kemasan' => '1 Liter',
                'stok' => 95,
                'stok_minimum' => 30,
                'lead_time' => 10,
                'harga_beli' => 95000,
                'harga_jual' => 140000,
                'lokasi_rak' => 'B-02-01',
                'supplier_id' => $sup2->id,
                'harga_supplier' => 95000,
            ],
            // Minyak Gandapura
            [
                'kode_barang' => 'SBS-MGD-60',
                'jenis_barang_id' => $mgd->id,
                'nama_barang' => 'Minyak Gandapura Cap SBS 60ml',
                'satuan' => 'Botol',
                'kemasan' => '60 ml',
                'stok' => 320,
                'stok_minimum' => 50,
                'lead_time' => 7,
                'harga_beli' => 9000,
                'harga_jual' => 13500,
                'lokasi_rak' => 'C-01-01',
                'supplier_id' => $sup3->id,
                'harga_supplier' => 9000,
            ],
            [
                'kode_barang' => 'SBS-MGD-500',
                'jenis_barang_id' => $mgd->id,
                'nama_barang' => 'Minyak Gandapura Curah 500ml',
                'satuan' => 'Botol',
                'kemasan' => '500 ml',
                'stok' => 45,
                'stok_minimum' => 20,
                'lead_time' => 14,
                'harga_beli' => 60000,
                'harga_jual' => 90000,
                'lokasi_rak' => 'C-01-02',
                'supplier_id' => $sup3->id,
                'harga_supplier' => 60000,
            ],
            // Minyak Terpentin
            [
                'kode_barang' => 'SBS-MTP-1L',
                'jenis_barang_id' => $mtp->id,
                'nama_barang' => 'Minyak Terpentin 1 Liter',
                'satuan' => 'Kaleng',
                'kemasan' => '1 Liter',
                'stok' => 180,
                'stok_minimum' => 40,
                'lead_time' => 14,
                'harga_beli' => 45000,
                'harga_jual' => 65000,
                'lokasi_rak' => 'D-01-01',
                'supplier_id' => $sup4->id,
                'harga_supplier' => 45000,
            ],
            // Minyak Akar Lawang
            [
                'kode_barang' => 'SBS-MAL-60',
                'jenis_barang_id' => $mal->id,
                'nama_barang' => 'Minyak Akar Lawang Cap SBS 60ml',
                'satuan' => 'Botol',
                'kemasan' => '60 ml',
                'stok' => 270,
                'stok_minimum' => 40,
                'lead_time' => 10,
                'harga_beli' => 11000,
                'harga_jual' => 16500,
                'lokasi_rak' => 'E-01-01',
                'supplier_id' => $sup2->id,
                'harga_supplier' => 11000,
            ],
            // Minyak Cengkeh
            [
                'kode_barang' => 'SBS-MCR-60',
                'jenis_barang_id' => $mcr->id,
                'nama_barang' => 'Minyak Cengkeh Cap SBS 60ml',
                'satuan' => 'Botol',
                'kemasan' => '60 ml',
                'stok' => 390,
                'stok_minimum' => 55,
                'lead_time' => 7,
                'harga_beli' => 13000,
                'harga_jual' => 19000,
                'lokasi_rak' => 'F-01-01',
                'supplier_id' => $sup1->id,
                'harga_supplier' => 13000,
            ],
        ];

        foreach ($barangList as $b) {
            $supplierId = $b['supplier_id'];
            $hargaSupplier = $b['harga_supplier'];
            unset($b['supplier_id'], $b['harga_supplier']);

            $barang = Barang::firstOrCreate(
                ['kode_barang' => $b['kode_barang']],
                array_merge($b, ['is_active' => true])
            );

            // Relasi barang_supplier
            if (! $barang->supplier()->where('supplier_id', $supplierId)->exists()) {
                $barang->supplier()->attach($supplierId, [
                    'harga_beli' => $hargaSupplier,
                    'lead_time' => $b['lead_time'],
                    'is_primary' => true,
                ]);
            }
        }

        $this->command->info('✅ Master data (kategori, supplier, barang) berhasil di-seed!');
    }
}
