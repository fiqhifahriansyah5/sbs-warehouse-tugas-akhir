<?php

namespace App\Http\Controllers;

use App\Models\Adjustment;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\Notifikasi;
use App\Models\ReturKeluar;
use App\Models\ReturMasuk;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Ringkasan stok berbasis Safety Stock (SS) & Reorder Point (ROP) terkini
        $activeBarangs = Barang::with(['jenisBarang', 'pengendalianPersediaan' => fn ($q) => $q->latest()])
            ->where('is_active', true)
            ->get();

        $totalBarang = $activeBarangs->count();
        $totalNilaiStok = $activeBarangs->sum(fn ($b) => (float) $b->stok * (float) $b->harga_beli);

        $stokHabisCount = $activeBarangs->filter(fn ($b) => $b->status_stok === 'habis')->count();
        $stokKritisCount = $activeBarangs->filter(fn ($b) => $b->status_stok === 'kritis')->count();
        $stokMenipisCount = $activeBarangs->filter(fn ($b) => in_array($b->status_stok, ['menipis', 'warning']))->count();
        $stokAmanCount = $activeBarangs->filter(fn ($b) => $b->status_stok === 'aman')->count();

        // Variabel kompatibilitas: stok kritis total (Habis + Kritis di bawah SS)
        $stokKritis = $stokHabisCount + $stokKritisCount;

        // Transaksi bulan ini
        $bulanIni = now()->format('Y-m');
        $masukBulanIni = BarangMasuk::where('tanggal_masuk', 'like', $bulanIni.'%')->count();
        $keluarBulanIni = BarangKeluar::where('tanggal_keluar', 'like', $bulanIni.'%')->count();

        // Notifikasi belum dibaca
        $notifikasiUnread = Notifikasi::where('is_read', false)->count();

        // Barang dengan prioritas pengadaan (Habis > Kritis > Menipis) berbasis SS & ROP
        $severityMap = [
            'habis' => 1,
            'kritis' => 2,
            'menipis' => 3,
            'warning' => 3,
        ];

        $barangPeringatan = $activeBarangs
            ->filter(fn ($b) => $b->status_stok !== 'aman')
            ->sortBy([
                fn ($a, $b) => ($severityMap[$a->status_stok] ?? 99) <=> ($severityMap[$b->status_stok] ?? 99),
                fn ($a, $b) => $a->stok <=> $b->stok,
            ])
            ->take(8)
            ->values();

        // Data grafik: barang masuk & keluar 6 bulan terakhir
        $grafikMasuk = $this->getGrafikData('barang_masuk', 'tanggal_masuk');
        $grafikKeluar = $this->getGrafikData('barang_keluar', 'tanggal_keluar');

        // Transaksi terbaru (5 terakhir per kategori)
        $transaksiTerbaru = collect()
            ->merge(BarangMasuk::with('supplier', 'pengguna')->latest()->limit(5)->get()->map(fn ($m) => [
                'tipe' => 'masuk',
                'no' => $m->no_transaksi,
                'tanggal' => $m->tanggal_masuk,
                'info' => $m->supplier->nama_supplier ?? '-',
                'user' => $m->pengguna->nama ?? '-',
            ]))
            ->merge(BarangKeluar::with('pengguna')->latest()->limit(5)->get()->map(fn ($k) => [
                'tipe' => 'keluar',
                'no' => $k->no_transaksi,
                'tanggal' => $k->tanggal_keluar,
                'info' => $k->tujuan ?? '-',
                'user' => $k->pengguna->nama ?? '-',
            ]))
            ->merge(Adjustment::with('pengguna')->latest()->limit(5)->get()->map(fn ($a) => [
                'tipe' => 'adjustment',
                'no' => $a->no_transaksi,
                'tanggal' => $a->tanggal_adjustment,
                'info' => $a->alasan ?? 'Penyesuaian Stok',
                'user' => $a->pengguna->nama ?? '-',
            ]))
            ->merge(ReturMasuk::with('pengguna')->latest()->limit(5)->get()->map(fn ($rm) => [
                'tipe' => 'retur_masuk',
                'no' => $rm->no_transaksi,
                'tanggal' => $rm->tanggal_retur,
                'info' => $rm->pelanggan ?? 'Pelanggan',
                'user' => $rm->pengguna->nama ?? '-',
            ]))
            ->merge(ReturKeluar::with('supplier', 'pengguna')->latest()->limit(5)->get()->map(fn ($rk) => [
                'tipe' => 'retur_keluar',
                'no' => $rk->no_transaksi,
                'tanggal' => $rk->tanggal_retur,
                'info' => $rk->supplier->nama_supplier ?? 'Supplier',
                'user' => $rk->pengguna->nama ?? '-',
            ]))
            ->sortByDesc('tanggal')
            ->take(10);

        return view('dashboard', compact(
            'totalBarang', 'totalNilaiStok', 'stokKritis',
            'stokHabisCount', 'stokKritisCount', 'stokMenipisCount', 'stokAmanCount',
            'masukBulanIni', 'keluarBulanIni', 'notifikasiUnread',
            'barangPeringatan', 'grafikMasuk', 'grafikKeluar',
            'transaksiTerbaru'
        ));
    }

    private function getGrafikData(string $table, string $dateColumn): array
    {
        $driver = DB::getDriverName();
        $dateExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', $dateColumn)"
            : "DATE_FORMAT($dateColumn, '%Y-%m')";

        $data = DB::table($table)
            ->select(DB::raw("{$dateExpr} as periode"), DB::raw('COUNT(*) as jumlah'))
            ->where($dateColumn, '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('periode')
            ->orderBy('periode')
            ->pluck('jumlah', 'periode')
            ->toArray();

        $result = [];
        for ($i = 5; $i >= 0; $i--) {
            $key = now()->subMonths($i)->format('Y-m');
            $result[$key] = $data[$key] ?? 0;
        }

        return $result;
    }
}
