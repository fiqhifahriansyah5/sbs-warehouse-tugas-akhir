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

        if ($request->boolean('print')) {
            return view('laporan.print-stok', compact('barangList', 'totalNilaiAset', 'totalStokFisik'));
        }

        return view('laporan.stok', compact('barangList', 'jenisList', 'totalNilaiAset', 'totalStokFisik'));
    }

    public function barangMasuk(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();
        $supplierList = Supplier::all();

        $query = BarangMasuk::with(['supplier', 'pengguna', 'detail.barang'])
            ->whereDate('tanggal_masuk', '>=', $startDate)
            ->whereDate('tanggal_masuk', '<=', $endDate)
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id));

        $transaksiList = $query->latest('tanggal_masuk')->get();
        $totalTransaksi = $transaksiList->count();
        $totalNominal = $transaksiList->sum(fn ($t) => $t->total);
        $totalKuantitas = DetailBarangMasuk::whereIn('barang_masuk_id', $transaksiList->pluck('id'))->sum('jumlah');

        if ($request->boolean('print')) {
            return view('laporan.print-barang-masuk', compact(
                'transaksiList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
            ));
        }

        return view('laporan.barang-masuk', compact(
            'transaksiList', 'supplierList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
        ));
    }

    public function barangKeluar(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();

        $query = BarangKeluar::with(['pengguna', 'detail.barang'])
            ->whereDate('tanggal_keluar', '>=', $startDate)
            ->whereDate('tanggal_keluar', '<=', $endDate)
            ->when($request->search, fn ($q, $s) => $q->where('tujuan', 'like', "%{$s}%")->orWhere('no_transaksi', 'like', "%{$s}%"));

        $transaksiList = $query->latest('tanggal_keluar')->get();
        $totalTransaksi = $transaksiList->count();
        $totalNominal = $transaksiList->sum(fn ($t) => $t->total);
        $totalKuantitas = DetailBarangKeluar::whereIn('barang_keluar_id', $transaksiList->pluck('id'))->sum('jumlah');

        if ($request->boolean('print')) {
            return view('laporan.print-barang-keluar', compact(
                'transaksiList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
            ));
        }

        return view('laporan.barang-keluar', compact(
            'transaksiList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
        ));
    }

    public function adjustment(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();

        $query = Adjustment::with(['pengguna', 'detail.barang'])
            ->whereDate('tanggal_adjustment', '>=', $startDate)
            ->whereDate('tanggal_adjustment', '<=', $endDate)
            ->when($request->jenis, fn ($q, $j) => $q->where('jenis', $j));

        $transaksiList = $query->latest('tanggal_adjustment')->get();
        $totalTransaksi = $transaksiList->count();
        $totalPenambahan = $transaksiList->where('jenis', 'penambahan')->count();
        $totalPengurangan = $transaksiList->where('jenis', 'pengurangan')->count();
        $totalKuantitas = DetailAdjustment::whereIn('adjustment_id', $transaksiList->pluck('id'))->sum('jumlah');

        if ($request->boolean('print')) {
            return view('laporan.print-adjustment', compact(
                'transaksiList', 'startDate', 'endDate',
                'totalTransaksi', 'totalPenambahan', 'totalPengurangan', 'totalKuantitas'
            ));
        }

        return view('laporan.adjustment', compact(
            'transaksiList', 'startDate', 'endDate',
            'totalTransaksi', 'totalPenambahan', 'totalPengurangan', 'totalKuantitas'
        ));
    }

    public function returMasuk(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();

        $query = ReturMasuk::with(['pengguna', 'barangKeluar', 'detail.barang'])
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

        if ($request->boolean('print')) {
            return view('laporan.print-retur-masuk', compact(
                'transaksiList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas', 'totalLayak', 'totalRusak'
            ));
        }

        return view('laporan.retur-masuk', compact(
            'transaksiList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas', 'totalLayak', 'totalRusak'
        ));
    }

    public function returKeluar(Request $request)
    {
        $startDate = $request->tanggal_dari ?? now()->startOfMonth()->toDateString();
        $endDate = $request->tanggal_sampai ?? now()->toDateString();
        $supplierList = Supplier::where('is_active', true)->orderBy('nama_supplier')->get();

        $query = ReturKeluar::with(['supplier', 'barangMasuk', 'pengguna', 'detail.barang'])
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

        if ($request->boolean('print')) {
            return view('laporan.print-retur-keluar', compact(
                'transaksiList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
            ));
        }

        return view('laporan.retur-keluar', compact(
            'transaksiList', 'supplierList', 'startDate', 'endDate', 'totalTransaksi', 'totalNominal', 'totalKuantitas'
        ));
    }
}
