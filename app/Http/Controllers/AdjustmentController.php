<?php

namespace App\Http\Controllers;

use App\Models\Adjustment;
use App\Models\Barang;
use App\Models\DetailAdjustment;
use App\Services\NotifikasiStokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $adjustmentList = Adjustment::with(['pengguna', 'detail.barang'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_transaksi', 'like', "%{$search}%")
                        ->orWhere('alasan', 'like', "%{$search}%")
                        ->orWhereHas('detail.barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($request->jenis, fn ($q, $j) => $q->where('jenis', $j))
            ->when($request->tanggal_dari, fn ($q, $d) => $q->whereDate('tanggal_adjustment', '>=', $d))
            ->when($request->tanggal_sampai, fn ($q, $d) => $q->whereDate('tanggal_adjustment', '<=', $d))
            ->latest('tanggal_adjustment')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('adjustment.index', compact('adjustmentList'));
    }

    public function create()
    {
        $noTransaksi = Adjustment::generateNoTransaksi();
        $barangList = Barang::where('is_active', true)->orderBy('nama_barang')->get();

        return view('adjustment.create', compact('noTransaksi', 'barangList'));
    }

    public function store(Request $request, NotifikasiStokService $notifikasiService)
    {
        $request->validate([
            'no_transaksi' => 'required|unique:adjustment,no_transaksi',
            'tanggal_adjustment' => 'required|date',
            'jenis' => 'required|in:penambahan,pengurangan',
            'alasan' => 'nullable|max:255',
            'keterangan' => 'nullable|max:500',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.harga' => 'required|numeric|min:0',
        ], [
            'items.required' => 'Pilih minimal satu barang yang akan disesuaikan.',
            'items.*.jumlah.min' => 'Jumlah penyesuaian harus lebih dari 0 (minimal 1).',
            'items.*.harga.min' => 'Harga satuan tidak boleh negatif.',
        ]);

        // Cegah duplikasi barang dalam satu formulir adjustment
        $barangIds = array_column($request->items, 'barang_id');
        if (count($barangIds) !== count(array_unique($barangIds))) {
            return back()->withInput()->with('error', 'Terdapat duplikasi item barang dalam formulir penyesuaian stok. Gabungkan jumlah penyesuaian pada satu baris barang.');
        }

        // Validasi ketersediaan stok khusus untuk jenis PENGURANGAN (pre-check)
        if ($request->jenis === 'pengurangan') {
            foreach ($request->items as $index => $item) {
                $barang = Barang::findOrFail($item['barang_id']);
                if ($item['jumlah'] > $barang->stok) {
                    return back()->withInput()->with(
                        'error',
                        "Jumlah pengurangan untuk {$barang->nama_barang} ({$item['jumlah']} {$barang->satuan}) melebihi stok yang tersedia di gudang ({$barang->stok} {$barang->satuan}). Transaksi dibatalkan untuk menjaga integritas data persediaan."
                    );
                }
            }
        }

        DB::transaction(function () use ($request, $notifikasiService) {
            $adjustment = Adjustment::create([
                'no_transaksi' => $request->no_transaksi,
                'pengguna_id' => auth()->id(),
                'tanggal_adjustment' => $request->tanggal_adjustment,
                'jenis' => $request->jenis,
                'alasan' => $request->alasan,
                'keterangan' => $request->keterangan,
                'status' => 'confirmed',
            ]);

            foreach ($request->items as $index => $item) {
                $barang = Barang::where('id', $item['barang_id'])->lockForUpdate()->firstOrFail();
                $stokSebelum = (int) $barang->stok;
                $jumlah = (int) $item['jumlah'];
                $harga = (float) $item['harga'];
                $subtotal = $jumlah * $harga;

                if ($request->jenis === 'penambahan') {
                    $stokSesudah = $stokSebelum + $jumlah;
                    $barang->increment('stok', $jumlah);
                } else {
                    // Validasi ketat di dalam pessimistic lock: tolak transaksi jika melebihi stok
                    if ($jumlah > $stokSebelum) {
                        throw ValidationException::withMessages([
                            "items.{$index}.jumlah" => "Jumlah pengurangan untuk {$barang->nama_barang} ({$jumlah} {$barang->satuan}) melebihi stok fisik tersedia ({$stokSebelum} {$barang->satuan}). Transaksi dibatalkan.",
                        ]);
                    }

                    $stokSesudah = $stokSebelum - $jumlah;
                    $barang->decrement('stok', $jumlah);
                }

                DetailAdjustment::create([
                    'adjustment_id' => $adjustment->id,
                    'barang_id' => $barang->id,
                    'stok_sebelum' => $stokSebelum,
                    'jumlah' => $jumlah,
                    'stok_sesudah' => $stokSesudah,
                    'harga_satuan' => $harga,
                    'subtotal' => $subtotal,
                ]);

                $notifikasiService->evaluasiStok($barang->id);
            }
        });

        return redirect()->route('adjustment.index')
            ->with('success', 'Adjustment stok berhasil disimpan dan mutasi persediaan telah dicatat.');
    }

    public function show(Adjustment $adjustment)
    {
        $adjustment->load(['pengguna', 'detail.barang.jenisBarang']);

        return view('adjustment.show', compact('adjustment'));
    }

    public function destroy(Adjustment $adjustment, NotifikasiStokService $notifikasiService)
    {
        // Jika adjustment adalah penambahan, pembatalan akan mengurangi stok. Cek kecukupan stok saat ini.
        if ($adjustment->jenis === 'penambahan') {
            foreach ($adjustment->detail as $detail) {
                $barang = Barang::find($detail->barang_id);
                if ($barang && $barang->stok < $detail->jumlah) {
                    return redirect()->route('adjustment.index')->with(
                        'error',
                        "Adjustment '{$adjustment->no_transaksi}' tidak dapat dihapus karena sisa stok '{$barang->nama_barang}' saat ini ({$barang->stok} {$barang->satuan}) lebih kecil dari jumlah penyesuaian ({$detail->jumlah} {$barang->satuan}) yang akan ditarik kembali (sebagian stok kemungkinan telah terjual atau dikeluarkan)."
                    );
                }
            }
        }

        try {
            DB::transaction(function () use ($adjustment, $notifikasiService) {
                foreach ($adjustment->detail as $detail) {
                    $barang = Barang::where('id', $detail->barang_id)->lockForUpdate()->first();
                    if ($barang) {
                        // Balikkan efek adjustment
                        if ($adjustment->jenis === 'penambahan') {
                            $barang->decrement('stok', $detail->jumlah);
                        } else {
                            $barang->increment('stok', $detail->jumlah);
                        }
                        $notifikasiService->evaluasiStok($barang->id);
                    }
                }
                $adjustment->detail()->delete();
                $adjustment->delete();
            });

            return redirect()->route('adjustment.index')
                ->with('success', "Adjustment '{$adjustment->no_transaksi}' berhasil dihapus dan kondisi stok telah dikembalikan.");
        } catch (\Throwable $e) {
            return redirect()->route('adjustment.index')->with('error', "Gagal menghapus adjustment: {$e->getMessage()}");
        }
    }
}
