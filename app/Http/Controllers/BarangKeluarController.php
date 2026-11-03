<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\DetailBarangKeluar;
use App\Models\ReturMasuk;
use App\Services\NotifikasiStokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarangKeluarController extends Controller
{
    public function index(Request $request)
    {
        $barangKeluarList = BarangKeluar::with(['pengguna', 'detail.barang', 'returMasuk'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_transaksi', 'like', "%{$search}%")
                        ->orWhere('tujuan', 'like', "%{$search}%")
                        ->orWhere('no_surat_jalan', 'like', "%{$search}%")
                        ->orWhereHas('detail.barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($request->tanggal_dari, fn ($q, $d) => $q->whereDate('tanggal_keluar', '>=', $d))
            ->when($request->tanggal_sampai, fn ($q, $d) => $q->whereDate('tanggal_keluar', '<=', $d))
            ->latest('tanggal_keluar')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('barang-keluar.index', compact('barangKeluarList'));
    }

    public function create()
    {
        $noTransaksi = BarangKeluar::generateNoTransaksi();
        $barangList = Barang::where('is_active', true)->where('stok', '>', 0)->orderBy('nama_barang')->get();

        return view('barang-keluar.create', compact('noTransaksi', 'barangList'));
    }

    public function store(Request $request, NotifikasiStokService $notifikasiService)
    {
        $request->validate([
            'no_transaksi' => 'required|unique:barang_keluar,no_transaksi',
            'tujuan' => 'required|max:150',
            'tanggal_keluar' => 'required|date',
            'no_surat_jalan' => 'nullable|max:50',
            'keterangan' => 'nullable|max:255',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        // Cek stok mencukupi
        foreach ($request->items as $item) {
            $barang = Barang::findOrFail($item['barang_id']);
            if ($barang->stok < $item['jumlah']) {
                return back()->withInput()->with('error', "Stok untuk {$barang->nama_barang} tidak mencukupi (Tersedia: {$barang->stok}, Diminta: {$item['jumlah']})");
            }
        }

        DB::transaction(function () use ($request, $notifikasiService) {
            $barangKeluar = BarangKeluar::create([
                'no_transaksi' => $request->no_transaksi,
                'pengguna_id' => auth()->id(),
                'tanggal_keluar' => $request->tanggal_keluar,
                'tujuan' => $request->tujuan,
                'no_surat_jalan' => $request->no_surat_jalan,
                'keterangan' => $request->keterangan,
                'status' => 'confirmed',
            ]);

            foreach ($request->items as $item) {
                $barang = Barang::findOrFail($item['barang_id']);
                $subtotal = $item['jumlah'] * $barang->harga_jual;

                DetailBarangKeluar::create([
                    'barang_keluar_id' => $barangKeluar->id,
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $barang->harga_jual,
                    'subtotal' => $subtotal,
                ]);

                // Kurangi stok barang
                $barang->decrement('stok', $item['jumlah']);

                // Evaluasi status stok dan buat/perbarui notifikasi jika kritis/warning
                $notifikasiService->evaluasiStok($barang->id);
            }
        });

        return redirect()->route('barang-keluar.index')->with('success', 'Transaksi barang keluar berhasil disimpan dan stok telah dikurangi!');
    }

    public function show(BarangKeluar $barangKeluar)
    {
        $barangKeluar->load(['pengguna', 'detail.barang.jenisBarang', 'returMasuk.pengguna', 'returMasuk.detail.barang']);

        return view('barang-keluar.show', compact('barangKeluar'));
    }

    public function destroy(BarangKeluar $barangKeluar, NotifikasiStokService $notifikasiService)
    {
        // 1. Cek apakah ada transaksi Retur Masuk yang mengacu ke transaksi Barang Keluar ini
        $returMasukTerkait = ReturMasuk::where('barang_keluar_id', $barangKeluar->id)
            ->orWhereHas('detail', function ($q) use ($barangKeluar) {
                $q->whereIn('detail_barang_keluar_id', $barangKeluar->detail->pluck('id'));
            })
            ->pluck('no_transaksi')
            ->unique();

        if ($returMasukTerkait->isNotEmpty()) {
            $daftarNoRetur = $returMasukTerkait->implode(', ');

            return redirect()->route('barang-keluar.index')->with(
                'error',
                "Transaksi barang keluar '{$barangKeluar->no_transaksi}' tidak dapat dihapus karena memiliki riwayat transaksi Retur Masuk ({$daftarNoRetur}). Untuk menjaga integritas data dan riwayat stok gudang, silakan batalkan atau hapus transaksi retur masuk terkait terlebih dahulu."
            );
        }

        try {
            DB::transaction(function () use ($barangKeluar, $notifikasiService) {
                foreach ($barangKeluar->detail as $detail) {
                    // Kembalikan stok barang
                    $barang = Barang::where('id', $detail->barang_id)->lockForUpdate()->first();
                    if ($barang) {
                        $barang->increment('stok', $detail->jumlah);
                        // Evaluasi ulang kondisi stok barang (mungkin pulih ke status aman)
                        $notifikasiService->evaluasiStok($barang->id);
                    }
                }
                $barangKeluar->detail()->delete();
                $barangKeluar->delete();
            });

            return redirect()->route('barang-keluar.index')->with('success', "Transaksi barang keluar '{$barangKeluar->no_transaksi}' berhasil dihapus dan stok telah dikembalikan ke gudang.");
        } catch (\Throwable $e) {
            return redirect()->route('barang-keluar.index')->with('error', "Gagal menghapus transaksi barang keluar: {$e->getMessage()}");
        }
    }
}
