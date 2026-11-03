<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\DetailBarangKeluar;
use App\Models\DetailReturMasuk;
use App\Models\ReturMasuk;
use App\Services\NotifikasiStokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturMasukController extends Controller
{
    /**
     * Tampilkan daftar transaksi retur masuk (penerimaan pengembalian dari pelanggan).
     */
    public function index(Request $request)
    {
        $returMasukList = ReturMasuk::with(['pengguna', 'barangKeluar', 'detail.barang'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_transaksi', 'like', "%{$search}%")
                        ->orWhere('pelanggan', 'like', "%{$search}%")
                        ->orWhere('alasan', 'like', "%{$search}%")
                        ->orWhere('no_referensi', 'like', "%{$search}%")
                        ->orWhereHas('barangKeluar', fn ($kq) => $kq->where('no_transaksi', 'like', "%{$search}%"))
                        ->orWhereHas('detail.barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($request->tanggal_dari, fn ($q, $d) => $q->whereDate('tanggal_retur', '>=', $d))
            ->when($request->tanggal_sampai, fn ($q, $d) => $q->whereDate('tanggal_retur', '<=', $d))
            ->latest('tanggal_retur')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('retur-masuk.index', compact('returMasukList'));
    }

    /**
     * Tampilkan form pembuatan retur masuk baru.
     */
    public function create()
    {
        $noTransaksi = ReturMasuk::generateNoTransaksi();
        $barangKeluarList = BarangKeluar::where('status', 'confirmed')
            ->latest('tanggal_keluar')
            ->limit(100)
            ->get();
        $barangList = Barang::where('is_active', true)->orderBy('nama_barang')->get();

        return view('retur-masuk.create', compact('noTransaksi', 'barangKeluarList', 'barangList'));
    }

    /**
     * AJAX endpoint: Mengambil detail barang dari transaksi pengeluaran (Barang Keluar) asal.
     */
    public function getBarangKeluarDetail(BarangKeluar $barangKeluar): JsonResponse
    {
        $barangKeluar->load(['detail.barang', 'detail.returMasukDetail']);

        $items = $barangKeluar->detail->map(function ($detail) {
            $barang = $detail->barang;
            $jumlahDiretur = (int) $detail->returMasukDetail->sum('jumlah');
            $sisaRetur = max(0, (int) $detail->jumlah - $jumlahDiretur);

            return [
                'detail_id' => $detail->id,
                'barang_id' => $detail->barang_id,
                'kode_barang' => $barang ? $barang->kode_barang : '-',
                'nama_barang' => $barang ? $barang->nama_barang : 'Barang tidak ditemukan',
                'satuan' => $barang ? $barang->satuan : 'Unit',
                'harga_satuan' => (float) $detail->harga_satuan,
                'jumlah_keluar' => (int) $detail->jumlah,
                'jumlah_diretur' => $jumlahDiretur,
                'sisa_retur' => $sisaRetur,
            ];
        });

        return response()->json([
            'barang_keluar_id' => $barangKeluar->id,
            'no_transaksi' => $barangKeluar->no_transaksi,
            'pelanggan' => $barangKeluar->tujuan,
            'tanggal_keluar' => $barangKeluar->tanggal_keluar->format('d/m/Y'),
            'no_surat_jalan' => $barangKeluar->no_surat_jalan ?: '-',
            'items' => $items,
        ]);
    }

    /**
     * Simpan transaksi retur masuk (penerimaan barang dari pelanggan).
     */
    public function store(Request $request, NotifikasiStokService $notifikasiService)
    {
        $request->validate([
            'no_transaksi' => 'required|unique:retur_masuk,no_transaksi',
            'barang_keluar_id' => 'nullable|exists:barang_keluar,id',
            'pelanggan' => 'required|max:150',
            'tanggal_retur' => 'required|date',
            'no_referensi' => 'nullable|max:50',
            'alasan' => 'required|max:255',
            'keterangan' => 'nullable|max:500',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.detail_barang_keluar_id' => 'nullable|exists:detail_barang_keluar,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.kondisi' => 'required|in:layak,rusak',
            'items.*.harga' => 'nullable|numeric|min:0',
        ], [
            'pelanggan.required' => 'Nama pelanggan / pengirim retur wajib diisi.',
            'alasan.required' => 'Alasan retur masuk wajib diisi.',
            'items.required' => 'Pilih minimal satu barang yang diretur.',
            'items.*.kondisi.in' => 'Kondisi barang harus layak atau rusak.',
        ]);

        DB::transaction(function () use ($request, $notifikasiService) {
            $barangKeluar = $request->filled('barang_keluar_id')
                ? BarangKeluar::findOrFail($request->barang_keluar_id)
                : null;

            $validatedItems = [];

            foreach ($request->items as $index => $item) {
                $barang = Barang::where('id', $item['barang_id'])->lockForUpdate()->firstOrFail();
                $detailKeluar = null;
                $hargaSatuan = isset($item['harga']) && (float) $item['harga'] > 0
                    ? (float) $item['harga']
                    : (float) $barang->harga_jual;

                // Jika terhubung dengan transaksi pengeluaran asal, validasi kuota
                if ($barangKeluar && ! empty($item['detail_barang_keluar_id'])) {
                    $detailKeluar = DetailBarangKeluar::where('id', $item['detail_barang_keluar_id'])
                        ->where('barang_keluar_id', $barangKeluar->id)
                        ->where('barang_id', $barang->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $detailKeluar) {
                        throw ValidationException::withMessages([
                            "items.{$index}.barang_id" => "Barang {$barang->nama_barang} tidak sesuai dengan transaksi pengeluaran asal.",
                        ]);
                    }

                    $sudahDiretur = (int) DetailReturMasuk::where('detail_barang_keluar_id', $detailKeluar->id)->sum('jumlah');
                    $sisaRetur = max(0, (int) $detailKeluar->jumlah - $sudahDiretur);

                    if ($item['jumlah'] > $sisaRetur) {
                        throw ValidationException::withMessages([
                            "items.{$index}.jumlah" => "Jumlah retur untuk {$barang->nama_barang} ({$item['jumlah']}) melebihi sisa yang dapat diretur ({$sisaRetur} {$barang->satuan}).",
                        ]);
                    }

                    $hargaSatuan = (float) $detailKeluar->harga_satuan;
                }

                $validatedItems[] = [
                    'barang' => $barang,
                    'detail_keluar' => $detailKeluar,
                    'jumlah' => (int) $item['jumlah'],
                    'kondisi' => $item['kondisi'],
                    'harga_satuan' => $hargaSatuan,
                    'keterangan' => $item['keterangan'] ?? null,
                ];
            }

            // Buat header retur masuk
            $returMasuk = ReturMasuk::create([
                'no_transaksi' => $request->no_transaksi,
                'pengguna_id' => auth()->id(),
                'barang_keluar_id' => $barangKeluar?->id,
                'pelanggan' => $request->pelanggan,
                'tanggal_retur' => $request->tanggal_retur,
                'no_referensi' => $request->no_referensi,
                'alasan' => $request->alasan,
                'keterangan' => $request->keterangan,
                'status' => 'confirmed',
            ]);

            // Simpan detail dan sesuaikan stok jika kondisi LAYAK
            foreach ($validatedItems as $vItem) {
                $subtotal = $vItem['jumlah'] * $vItem['harga_satuan'];

                DetailReturMasuk::create([
                    'retur_masuk_id' => $returMasuk->id,
                    'detail_barang_keluar_id' => $vItem['detail_keluar']?->id,
                    'barang_id' => $vItem['barang']->id,
                    'jumlah' => $vItem['jumlah'],
                    'kondisi' => $vItem['kondisi'],
                    'harga_satuan' => $vItem['harga_satuan'],
                    'subtotal' => $subtotal,
                    'keterangan' => $vItem['keterangan'],
                ]);

                // ATURAN BISNIS KONDISI BARANG:
                // Barang LAYAK: Menambah stok tersedia di gudang.
                // Barang RUSAK: Dicatat sebagai retur rusak/karantina, TIDAK menambah stok tersedia!
                if ($vItem['kondisi'] === 'layak') {
                    $vItem['barang']->increment('stok', $vItem['jumlah']);
                    $notifikasiService->evaluasiStok($vItem['barang']->id);
                }
            }
        });

        return redirect()->route('retur-masuk.index')
            ->with('success', 'Retur masuk berhasil disimpan. Barang dengan kondisi layak telah ditambahkan ke stok.');
    }

    /**
     * Tampilkan detail transaksi retur masuk.
     */
    public function show(ReturMasuk $returMasuk)
    {
        $returMasuk->load(['pengguna', 'barangKeluar', 'detail.barang.jenisBarang', 'detail.detailBarangKeluar']);

        return view('retur-masuk.show', compact('returMasuk'));
    }

    /**
     * Batalkan / hapus transaksi retur masuk dan sesuaikan kembali stok.
     */
    public function destroy(ReturMasuk $returMasuk, NotifikasiStokService $notifikasiService)
    {
        // Cek jika kondisi barang 'layak' (yang sebelumnya menambah stok gudang), pastikan stok saat ini cukup untuk ditarik kembali
        foreach ($returMasuk->detail as $detail) {
            if ($detail->kondisi === 'layak') {
                $barang = Barang::find($detail->barang_id);
                if ($barang && $barang->stok < $detail->jumlah) {
                    return redirect()->route('retur-masuk.index')->with(
                        'error',
                        "Transaksi retur masuk '{$returMasuk->no_transaksi}' tidak dapat dibatalkan karena sisa stok '{$barang->nama_barang}' saat ini ({$barang->stok} {$barang->satuan}) lebih kecil dari jumlah retur layak ({$detail->jumlah} {$barang->satuan}) yang akan ditarik kembali (sebagian stok kemungkinan telah terjual atau dikeluarkan)."
                    );
                }
            }
        }

        try {
            DB::transaction(function () use ($returMasuk, $notifikasiService) {
                foreach ($returMasuk->detail as $detail) {
                    // Balikkan efek: kurangi stok HANYA jika barang sebelumnya berstatus LAYAK
                    if ($detail->kondisi === 'layak') {
                        $barang = Barang::where('id', $detail->barang_id)->lockForUpdate()->first();
                        if ($barang) {
                            $barang->decrement('stok', $detail->jumlah);
                            $notifikasiService->evaluasiStok($barang->id);
                        }
                    }
                }
                $returMasuk->detail()->delete();
                $returMasuk->delete();
            });

            return redirect()->route('retur-masuk.index')
                ->with('success', "Retur masuk '{$returMasuk->no_transaksi}' berhasil dibatalkan dan penyesuaian stok telah dikembalikan.");
        } catch (\Throwable $e) {
            return redirect()->route('retur-masuk.index')->with('error', "Gagal membatalkan transaksi retur masuk: {$e->getMessage()}");
        }
    }
}
