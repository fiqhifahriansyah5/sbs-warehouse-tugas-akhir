<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\ReturKeluar;
use App\Models\Supplier;
use App\Services\NotifikasiStokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarangMasukController extends Controller
{
    public function index(Request $request)
    {
        $barangMasukList = BarangMasuk::with(['supplier', 'pengguna', 'detail.barang', 'returKeluar'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_transaksi', 'like', "%{$search}%")
                        ->orWhere('no_surat_jalan', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('nama_supplier', 'like', "%{$search}%"))
                        ->orWhereHas('detail.barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($request->tanggal_dari, fn ($q, $d) => $q->whereDate('tanggal_masuk', '>=', $d))
            ->when($request->tanggal_sampai, fn ($q, $d) => $q->whereDate('tanggal_masuk', '<=', $d))
            ->latest('tanggal_masuk')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('barang-masuk.index', compact('barangMasukList'));
    }

    public function create()
    {
        $noTransaksi = BarangMasuk::generateNoTransaksi();
        $supplierList = Supplier::where('is_active', true)->get();
        $barangList = Barang::where('is_active', true)->orderBy('nama_barang')->get();

        return view('barang-masuk.create', compact('noTransaksi', 'supplierList', 'barangList'));
    }

    public function store(Request $request, NotifikasiStokService $notifikasiService)
    {
        $request->validate([
            'no_transaksi' => 'required|unique:barang_masuk,no_transaksi',
            'supplier_id' => 'required|exists:supplier,id',
            'tanggal_masuk' => 'required|date',
            'no_surat_jalan' => 'nullable|max:50',
            'keterangan' => 'nullable|max:255',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.harga' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $notifikasiService) {
            $barangMasuk = BarangMasuk::create([
                'no_transaksi' => $request->no_transaksi,
                'supplier_id' => $request->supplier_id,
                'pengguna_id' => auth()->id(),
                'tanggal_masuk' => $request->tanggal_masuk,
                'no_surat_jalan' => $request->no_surat_jalan,
                'keterangan' => $request->keterangan,
                'status' => 'confirmed',
            ]);

            foreach ($request->items as $item) {
                $subtotal = $item['jumlah'] * $item['harga'];

                DetailBarangMasuk::create([
                    'barang_masuk_id' => $barangMasuk->id,
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga'],
                    'subtotal' => $subtotal,
                ]);

                // Update stok barang
                $barang = Barang::findOrFail($item['barang_id']);
                $barang->increment('stok', $item['jumlah']);
                // Update harga beli jika ada perubahan
                $barang->update(['harga_beli' => $item['harga']]);

                // Evaluasi status stok setelah bertambah (mungkin pulih ke status aman)
                $notifikasiService->evaluasiStok($barang->id);
            }
        });

        return redirect()->route('barang-masuk.index')->with('success', 'Transaksi barang masuk berhasil disimpan dan stok telah bertambah!');
    }

    public function show(BarangMasuk $barangMasuk)
    {
        $barangMasuk->load(['supplier', 'pengguna', 'detail.barang.jenisBarang', 'returKeluar.pengguna', 'returKeluar.detail.barang']);

        return view('barang-masuk.show', compact('barangMasuk'));
    }

    public function destroy(BarangMasuk $barangMasuk, NotifikasiStokService $notifikasiService)
    {
        // 1. Cek apakah ada transaksi Retur Keluar yang mengacu ke transaksi Barang Masuk ini
        $returKeluarTerkait = ReturKeluar::where('barang_masuk_id', $barangMasuk->id)
            ->orWhereHas('detail', function ($q) use ($barangMasuk) {
                $q->whereIn('detail_barang_masuk_id', $barangMasuk->detail->pluck('id'));
            })
            ->pluck('no_transaksi')
            ->unique();

        if ($returKeluarTerkait->isNotEmpty()) {
            $daftarNoRetur = $returKeluarTerkait->implode(', ');

            return redirect()->route('barang-masuk.index')->with(
                'error',
                "Transaksi barang masuk '{$barangMasuk->no_transaksi}' tidak dapat dihapus karena memiliki riwayat transaksi Retur Keluar ({$daftarNoRetur}). Untuk menjaga integritas data dan riwayat stok gudang, silakan batalkan atau hapus transaksi retur keluar terkait terlebih dahulu."
            );
        }

        // 2. Cek apakah sisa stok barang di gudang mencukupi untuk dikurangi kembali
        foreach ($barangMasuk->detail as $detail) {
            $barang = Barang::find($detail->barang_id);
            if ($barang && $barang->stok < $detail->jumlah) {
                return redirect()->route('barang-masuk.index')->with(
                    'error',
                    "Transaksi barang masuk '{$barangMasuk->no_transaksi}' tidak dapat dihapus karena sisa stok '{$barang->nama_barang}' saat ini ({$barang->stok} {$barang->satuan}) tidak mencukupi untuk dikurangi {$detail->jumlah} {$barang->satuan} (sebagian stok kemungkinan telah terjual atau dikeluarkan)."
                );
            }
        }

        try {
            DB::transaction(function () use ($barangMasuk, $notifikasiService) {
                foreach ($barangMasuk->detail as $detail) {
                    $barang = Barang::where('id', $detail->barang_id)->lockForUpdate()->first();
                    if ($barang) {
                        $barang->decrement('stok', $detail->jumlah);
                        $notifikasiService->evaluasiStok($barang->id);
                    }
                }
                $barangMasuk->detail()->delete();
                $barangMasuk->delete();
            });

            return redirect()->route('barang-masuk.index')->with('success', "Transaksi barang masuk '{$barangMasuk->no_transaksi}' berhasil dihapus dan stok barang telah disesuaikan kembali.");
        } catch (\Throwable $e) {
            return redirect()->route('barang-masuk.index')->with('error', "Gagal menghapus transaksi barang masuk: {$e->getMessage()}");
        }
    }
}
