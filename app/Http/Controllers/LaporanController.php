<?php

namespace App\Http\Controllers;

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
use App\Models\ReturKeluar;
use App\Models\ReturMasuk;
use App\Models\Supplier;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Format rincian kuantitas per satuan (misal: "77 Botol, 10 Jeriken").
     *
     * @param  array<string, int|float>  $satuanMap
     */
    private function formatRincianSatuan(array $satuanMap): string
    {
        if (empty($satuanMap)) {
            return '-';
        }

        return collect($satuanMap)
            ->filter(fn ($qty) => $qty > 0)
            ->map(fn ($qty, $satuan) => number_format($qty, 0, ',', '.').' '.$satuan)
            ->implode(', ') ?: '-';
    }

    public function stok(Request $request)
    {
        $jenisList = JenisBarang::all();

        $query = Barang::with(['jenisBarang', 'pengendalianPersediaan' => fn ($q) => $q->latest()])
            ->when($request->jenis_id, fn ($q, $id) => $q->where('jenis_barang_id', $id));

        $barangList = $query->orderBy('nama_barang')->get();

        // Filter status jika ada (habis, kritis, menipis, aman)
        if ($request->filled('status')) {
            $targetStatus = $request->status;
            $barangList = $barangList->filter(function ($b) use ($targetStatus) {
                if ($targetStatus === 'menipis' || $targetStatus === 'warning') {
                    return in_array($b->status_stok, ['menipis', 'warning']);
                }

                return $b->status_stok === $targetStatus;
            });
        }

        $totalNilaiAset = $barangList->sum(fn ($b) => $b->stok * $b->harga_beli);
        $totalStokFisik = $barangList->sum('stok');

        // Rekapitulasi per Jenis Barang
        $rekapJenis = $barangList->groupBy(function ($b) {
            return $b->jenisBarang->nama_jenis ?? 'Tanpa Kategori';
        })->map(function ($items, $namaJenis) {
            $satuanGroups = $items->groupBy(fn ($b) => $b->satuan ?: 'Unit');
            $stokPerSatuan = $satuanGroups->map(fn ($g) => $g->sum('stok'))->toArray();

            return [
                'nama_jenis' => $namaJenis,
                'jumlah_item' => $items->count(),
                'stok_per_satuan' => $stokPerSatuan,
                'rincian_satuan' => $this->formatRincianSatuan($stokPerSatuan),
                'total_stok' => $items->sum('stok'),
                'total_nilai' => $items->sum(fn ($b) => $b->stok * $b->harga_beli),
            ];
        })->values();

        if ($request->boolean('print')) {
            return view('laporan.print-stok', compact('barangList', 'rekapJenis', 'totalNilaiAset', 'totalStokFisik'));
        }

        return view('laporan.stok', compact('barangList', 'jenisList', 'rekapJenis', 'totalNilaiAset', 'totalStokFisik'));
    }

    public function barangMasuk(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();
        $supplierList = Supplier::all();

        $query = BarangMasuk::with(['supplier', 'pengguna', 'detail.barang.jenisBarang'])
            ->whereDate('tanggal_masuk', '>=', $startDate)
            ->whereDate('tanggal_masuk', '<=', $endDate)
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id));

        $transaksiList = $query->latest('tanggal_masuk')->get();
        $totalTransaksi = $transaksiList->count();
        $totalNominal = $transaksiList->sum(fn ($t) => $t->total);
        $totalKuantitas = DetailBarangMasuk::whereIn('barang_masuk_id', $transaksiList->pluck('id'))->sum('jumlah');

        // Rekapitulasi per Jenis Barang
        $allDetails = $transaksiList->flatMap->detail;
        $rekapJenis = $allDetails->groupBy(function ($d) {
            return $d->barang?->jenisBarang?->nama_jenis ?? 'Tanpa Kategori';
        })->map(function ($details, $namaJenis) {
            $jumlahTransaksi = $details->pluck('barang_masuk_id')->unique()->count();
            $satuanGroups = $details->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit');
            $kuantitasPerSatuan = $satuanGroups->map(fn ($g) => $g->sum('jumlah'))->toArray();

            return [
                'nama_jenis' => $namaJenis,
                'jumlah_transaksi' => $jumlahTransaksi,
                'kuantitas_per_satuan' => $kuantitasPerSatuan,
                'rincian_satuan' => $this->formatRincianSatuan($kuantitasPerSatuan),
                'total_kuantitas' => $details->sum('jumlah'),
                'total_nominal' => $details->sum('subtotal'),
            ];
        })->values();

        if ($request->boolean('print')) {
            return view('laporan.print-barang-masuk', compact(
                'transaksiList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
            ));
        }

        return view('laporan.barang-masuk', compact(
            'transaksiList', 'supplierList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
        ));
    }

    public function barangKeluar(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();

        $query = BarangKeluar::with(['pengguna', 'detail.barang.jenisBarang'])
            ->whereDate('tanggal_keluar', '>=', $startDate)
            ->whereDate('tanggal_keluar', '<=', $endDate)
            ->when($request->search, fn ($q, $s) => $q->where('tujuan', 'like', "%{$s}%")->orWhere('no_transaksi', 'like', "%{$s}%"));

        $transaksiList = $query->latest('tanggal_keluar')->get();
        $totalTransaksi = $transaksiList->count();
        $totalNominal = $transaksiList->sum(fn ($t) => $t->total);
        $totalKuantitas = DetailBarangKeluar::whereIn('barang_keluar_id', $transaksiList->pluck('id'))->sum('jumlah');

        // Rekapitulasi per Jenis Barang
        $allDetails = $transaksiList->flatMap->detail;
        $rekapJenis = $allDetails->groupBy(function ($d) {
            return $d->barang?->jenisBarang?->nama_jenis ?? 'Tanpa Kategori';
        })->map(function ($details, $namaJenis) {
            $jumlahTransaksi = $details->pluck('barang_keluar_id')->unique()->count();
            $satuanGroups = $details->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit');
            $kuantitasPerSatuan = $satuanGroups->map(fn ($g) => $g->sum('jumlah'))->toArray();

            return [
                'nama_jenis' => $namaJenis,
                'jumlah_transaksi' => $jumlahTransaksi,
                'kuantitas_per_satuan' => $kuantitasPerSatuan,
                'rincian_satuan' => $this->formatRincianSatuan($kuantitasPerSatuan),
                'total_kuantitas' => $details->sum('jumlah'),
                'total_nominal' => $details->sum('subtotal'),
            ];
        })->values();

        if ($request->boolean('print')) {
            return view('laporan.print-barang-keluar', compact(
                'transaksiList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
            ));
        }

        return view('laporan.barang-keluar', compact(
            'transaksiList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
        ));
    }

    public function adjustment(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();

        $query = Adjustment::with(['pengguna', 'detail.barang.jenisBarang'])
            ->whereDate('tanggal_adjustment', '>=', $startDate)
            ->whereDate('tanggal_adjustment', '<=', $endDate)
            ->when($request->jenis, fn ($q, $j) => $q->where('jenis', $j));

        $transaksiList = $query->latest('tanggal_adjustment')->get();
        $totalTransaksi = $transaksiList->count();
        $totalPenambahan = $transaksiList->where('jenis', 'penambahan')->count();
        $totalPengurangan = $transaksiList->where('jenis', 'pengurangan')->count();
        $totalKuantitas = DetailAdjustment::whereIn('adjustment_id', $transaksiList->pluck('id'))->sum('jumlah');

        // Rekapitulasi per Jenis Barang
        $detailWithJenis = $transaksiList->flatMap(function ($t) {
            return $t->detail->map(function ($d) use ($t) {
                $d->transaksi_jenis = $t->jenis;

                return $d;
            });
        });

        $rekapJenis = $detailWithJenis->groupBy(function ($d) {
            return $d->barang?->jenisBarang?->nama_jenis ?? 'Tanpa Kategori';
        })->map(function ($details, $namaJenis) {
            $jumlahTransaksi = $details->pluck('adjustment_id')->unique()->count();

            $penambahanDetails = $details->where('transaksi_jenis', 'penambahan');
            $penguranganDetails = $details->where('transaksi_jenis', 'pengurangan');

            $penambahanPerSatuan = $penambahanDetails->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit')
                ->map(fn ($g) => $g->sum('jumlah'))->toArray();

            $penguranganPerSatuan = $penguranganDetails->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit')
                ->map(fn ($g) => $g->sum('jumlah'))->toArray();

            return [
                'nama_jenis' => $namaJenis,
                'jumlah_transaksi' => $jumlahTransaksi,
                'penambahan_per_satuan' => $penambahanPerSatuan,
                'pengurangan_per_satuan' => $penguranganPerSatuan,
                'rincian_penambahan' => $this->formatRincianSatuan($penambahanPerSatuan),
                'rincian_pengurangan' => $this->formatRincianSatuan($penguranganPerSatuan),
                'total_penambahan' => $penambahanDetails->sum('jumlah'),
                'total_pengurangan' => $penguranganDetails->sum('jumlah'),
            ];
        })->values();

        if ($request->boolean('print')) {
            return view('laporan.print-adjustment', compact(
                'transaksiList', 'rekapJenis', 'startDate', 'endDate',
                'totalTransaksi', 'totalPenambahan', 'totalPengurangan', 'totalKuantitas'
            ));
        }

        return view('laporan.adjustment', compact(
            'transaksiList', 'rekapJenis', 'startDate', 'endDate',
            'totalTransaksi', 'totalPenambahan', 'totalPengurangan', 'totalKuantitas'
        ));
    }

    public function returMasuk(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();

        $query = ReturMasuk::with(['pengguna', 'barangKeluar', 'detail.barang.jenisBarang'])
            ->whereDate('tanggal_retur', '>=', $startDate)
            ->whereDate('tanggal_retur', '<=', $endDate)
            ->when($request->search, fn ($q, $s) => $q->where(function ($sub) use ($s) {
                $sub->where('pelanggan', 'like', "%{$s}%")
                    ->orWhere('no_transaksi', 'like', "%{$s}%")
                    ->orWhere('alasan', 'like', "%{$s}%");
            }));

        $transaksiList = $query->latest('tanggal_retur')->get();
        $totalTransaksi = $transaksiList->count();
        $totalNominal = $transaksiList->sum(fn ($t) => $t->total);
        $totalKuantitas = DetailReturMasuk::whereIn('retur_masuk_id', $transaksiList->pluck('id'))->sum('jumlah');
        $totalLayak = DetailReturMasuk::whereIn('retur_masuk_id', $transaksiList->pluck('id'))->where('kondisi', 'layak')->sum('jumlah');
        $totalRusak = DetailReturMasuk::whereIn('retur_masuk_id', $transaksiList->pluck('id'))->where('kondisi', 'rusak')->sum('jumlah');

        // Rekapitulasi per Jenis Barang
        $allDetails = $transaksiList->flatMap->detail;
        $rekapJenis = $allDetails->groupBy(function ($d) {
            return $d->barang?->jenisBarang?->nama_jenis ?? 'Tanpa Kategori';
        })->map(function ($details, $namaJenis) {
            $jumlahTransaksi = $details->pluck('retur_masuk_id')->unique()->count();

            $layakDetails = $details->where('kondisi', 'layak');
            $rusakDetails = $details->where('kondisi', 'rusak');

            $layakPerSatuan = $layakDetails->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit')
                ->map(fn ($g) => $g->sum('jumlah'))->toArray();

            $rusakPerSatuan = $rusakDetails->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit')
                ->map(fn ($g) => $g->sum('jumlah'))->toArray();

            $totalPerSatuan = $details->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit')
                ->map(fn ($g) => $g->sum('jumlah'))->toArray();

            return [
                'nama_jenis' => $namaJenis,
                'jumlah_transaksi' => $jumlahTransaksi,
                'rincian_layak' => $this->formatRincianSatuan($layakPerSatuan),
                'rincian_rusak' => $this->formatRincianSatuan($rusakPerSatuan),
                'rincian_total' => $this->formatRincianSatuan($totalPerSatuan),
                'total_layak' => $layakDetails->sum('jumlah'),
                'total_rusak' => $rusakDetails->sum('jumlah'),
                'total_kuantitas' => $details->sum('jumlah'),
                'total_nominal' => $details->sum('subtotal'),
            ];
        })->values();

        if ($request->boolean('print')) {
            return view('laporan.print-retur-masuk', compact(
                'transaksiList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas', 'totalLayak', 'totalRusak'
            ));
        }

        return view('laporan.retur-masuk', compact(
            'transaksiList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas', 'totalLayak', 'totalRusak'
        ));
    }

    public function returKeluar(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();
        $supplierList = Supplier::where('is_active', true)->orderBy('nama_supplier')->get();

        $query = ReturKeluar::with(['supplier', 'barangMasuk', 'pengguna', 'detail.barang.jenisBarang'])
            ->whereDate('tanggal_retur', '>=', $startDate)
            ->whereDate('tanggal_retur', '<=', $endDate)
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->search, fn ($q, $s) => $q->where(function ($sub) use ($s) {
                $sub->where('no_transaksi', 'like', "%{$s}%")
                    ->orWhere('alasan', 'like', "%{$s}%")
                    ->orWhere('no_referensi', 'like', "%{$s}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('nama_supplier', 'like', "%{$s}%"));
            }));

        $transaksiList = $query->latest('tanggal_retur')->get();
        $totalTransaksi = $transaksiList->count();
        $totalNominal = $transaksiList->sum(fn ($t) => $t->total);
        $totalKuantitas = DetailReturKeluar::whereIn('retur_keluar_id', $transaksiList->pluck('id'))->sum('jumlah');

        // Rekapitulasi per Jenis Barang
        $allDetails = $transaksiList->flatMap->detail;
        $rekapJenis = $allDetails->groupBy(function ($d) {
            return $d->barang?->jenisBarang?->nama_jenis ?? 'Tanpa Kategori';
        })->map(function ($details, $namaJenis) {
            $jumlahTransaksi = $details->pluck('retur_keluar_id')->unique()->count();
            $satuanGroups = $details->groupBy(fn ($d) => $d->barang?->satuan ?: 'Unit');
            $kuantitasPerSatuan = $satuanGroups->map(fn ($g) => $g->sum('jumlah'))->toArray();

            return [
                'nama_jenis' => $namaJenis,
                'jumlah_transaksi' => $jumlahTransaksi,
                'kuantitas_per_satuan' => $kuantitasPerSatuan,
                'rincian_satuan' => $this->formatRincianSatuan($kuantitasPerSatuan),
                'total_kuantitas' => $details->sum('jumlah'),
                'total_nominal' => $details->sum('subtotal'),
            ];
        })->values();

        if ($request->boolean('print')) {
            return view('laporan.print-retur-keluar', compact(
                'transaksiList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
            ));
        }

        return view('laporan.retur-keluar', compact(
            'transaksiList', 'supplierList', 'rekapJenis', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
        ));
    }
}
