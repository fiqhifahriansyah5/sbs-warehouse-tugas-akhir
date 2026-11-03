<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailReturKeluar;
use App\Models\ReturKeluar;
use App\Models\Supplier;
use App\Services\NotifikasiStokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturKeluarController extends Controller
{
    /**
     * Tampilkan daftar transaksi retur keluar (pengembalian ke supplier).
     */
    public function index(Request $request)
    {
        $returKeluarList = ReturKeluar::with(['pengguna', 'supplier', 'barangMasuk', 'detail.barang'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_transaksi', 'like', "%{$search}%")
                        ->orWhere('alasan', 'like', "%{$search}%")
                        ->orWhere('no_referensi', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('nama_supplier', 'like', "%{$search}%"))
                        ->orWhereHas('barangMasuk', fn ($mq) => $mq->where('no_transaksi', 'like', "%{$search}%"))
                        ->orWhereHas('detail.barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->tanggal_dari, fn ($q, $d) => $q->whereDate('tanggal_retur', '>=', $d))
            ->when($request->tanggal_sampai, fn ($q, $d) => $q->whereDate('tanggal_retur', '<=', $d))
            ->latest('tanggal_retur')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $supplierList = Supplier::where('is_active', true)->orderBy('nama_supplier')->get();

        return view('retur-keluar.index', compact('returKeluarList', 'supplierList'));
    }

    /**
     * Tampilkan form pembuatan retur keluar baru.
     */
    public function create()
    {
        $noTransaksi = ReturKeluar::generateNoTransaksi();
        $supplierList = Supplier::where('is_active', true)->orderBy('nama_supplier')->get();

        return view('retur-keluar.create', compact('noTransaksi', 'supplierList'));
    }

    /**
     * AJAX endpoint: Mengambil transaksi barang masuk berdasarkan supplier.
     */
    public function getBarangMasukBySupplier(Supplier $supplier): JsonResponse
    {
        $list = BarangMasuk::where('supplier_id', $supplier->id)
            ->where('status', 'confirmed')
            ->latest('tanggal_masuk')
            ->get(['id', 'no_transaksi', 'tanggal_masuk', 'no_surat_jalan'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'no_transaksi' => $item->no_transaksi,
                'tanggal_masuk' => $item->tanggal_masuk->format('d/m/Y'),
                'no_surat_jalan' => $item->no_surat_jalan ?: '-',
            ]);

        return response()->json($list);
    }

    /**
     * AJAX endpoint: Mengambil detail item barang dari transaksi barang masuk terpilih.
     */
    public function getBarangMasukDetail(BarangMasuk $barangMasuk): JsonResponse
    {
        $barangMasuk->load(['detail.barang', 'detail.returKeluarDetail']);

        $items = $barangMasuk->detail->map(function ($detail) {
            $barang = $detail->barang;
            $jumlahDiretur = (int) $detail->returKeluarDetail->sum('jumlah');
            $sisaRetur = max(0, (int) $detail->jumlah - $jumlahDiretur);

            return [
                'detail_id' => $detail->id,
                'barang_id' => $detail->barang_id,
                'kode_barang' => $barang ? $barang->kode_barang : '-',
                'nama_barang' => $barang ? $barang->nama_barang : 'Barang tidak ditemukan',
                'satuan' => $barang ? $barang->satuan : 'Unit',
                'harga_satuan' => (float) $detail->harga_satuan,
                'jumlah_diterima' => (int) $detail->jumlah,
                'jumlah_diretur' => $jumlahDiretur,
                'sisa_retur' => $sisaRetur,
                'stok_gudang' => $barang ? (int) $barang->stok : 0,
            ];
        });

        return response()->json([
            'barang_masuk_id' => $barangMasuk->id,
            'no_transaksi' => $barangMasuk->no_transaksi,
            'supplier_id' => $barangMasuk->supplier_id,
            'items' => $items,
        ]);
    }

    /**
     * Simpan transaksi retur keluar (pengembalian ke supplier).
     */
    public function store(Request $request, NotifikasiStokService $notifikasiService)
    {
        $request->validate([
            'no_transaksi' => 'required|unique:retur_keluar,no_transaksi',
            'supplier_id' => 'required|exists:supplier,id',
            'barang_masuk_id' => 'required|exists:barang_masuk,id',
            'tanggal_retur' => 'required|date',
            'no_referensi' => 'nullable|max:50',
            'alasan' => 'required|max:255',
            'keterangan' => 'nullable|max:500',
            'items' => 'required|array|min:1',
            'items.*.detail_barang_masuk_id' => 'required|exists:detail_barang_masuk,id',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ], [
            'alasan.required' => 'Alasan retur keluar wajib diisi.',
            'items.required' => 'Pilih minimal satu barang yang akan diretur.',
            'items.*.jumlah.min' => 'Jumlah retur harus minimal 1.',
        ]);

        DB::transaction(function () use ($request, $notifikasiService) {
            // 1. Validasi transaksi barang masuk harus sesuai dengan supplier terpilih
            $barangMasuk = BarangMasuk::where('id', $request->barang_masuk_id)
                ->where('supplier_id', $request->supplier_id)
                ->first();

            if (! $barangMasuk) {
                throw ValidationException::withMessages([
                    'barang_masuk_id' => 'Transaksi penerimaan barang masuk tidak cocok dengan supplier yang dipilih.',
                ]);
            }

            // 2. Cegah duplikasi detail item dalam satu form submission
            $detailIds = array_column($request->items, 'detail_barang_masuk_id');
            if (count($detailIds) !== count(array_unique($detailIds))) {
                throw ValidationException::withMessages([
                    'items' => 'Terdapat duplikasi item barang dalam formulir retur.',
                ]);
            }

            // 3. Validasi kuota retur dan stok fisik dengan pessimistic locking
            $validatedItems = [];
            foreach ($request->items as $index => $item) {
                $detailMasuk = DetailBarangMasuk::where('id', $item['detail_barang_masuk_id'])
                    ->where('barang_masuk_id', $barangMasuk->id)
                    ->where('barang_id', $item['barang_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $detailMasuk) {
                    throw ValidationException::withMessages([
                        "items.{$index}.barang_id" => 'Barang yang dipilih tidak termasuk dalam transaksi penerimaan asal.',
                    ]);
                }

                $barang = Barang::where('id', $item['barang_id'])->lockForUpdate()->firstOrFail();

                // Hitung jumlah yang sudah pernah diretur dari detail penerimaan ini
                $sudahDiretur = (int) DetailReturKeluar::where('detail_barang_masuk_id', $detailMasuk->id)->sum('jumlah');
                $sisaRetur = max(0, (int) $detailMasuk->jumlah - $sudahDiretur);

                // Aturan: jumlah retur tidak boleh melebihi sisa kuota penerimaan asal
                if ($item['jumlah'] > $sisaRetur) {
                    throw ValidationException::withMessages([
                        "items.{$index}.jumlah" => "Jumlah retur untuk {$barang->nama_barang} ({$item['jumlah']}) melebihi sisa yang dapat diretur ({$sisaRetur} {$barang->satuan}).",
                    ]);
                }

                // Aturan: stok fisik di gudang harus mencukupi untuk dikeluarkan
                if ($item['jumlah'] > $barang->stok) {
                    throw ValidationException::withMessages([
                        "items.{$index}.jumlah" => "Stok fisik untuk {$barang->nama_barang} di gudang tidak mencukupi (Tersedia: {$barang->stok}, Diminta retur: {$item['jumlah']}).",
                    ]);
                }

                $validatedItems[] = [
                    'detail_masuk' => $detailMasuk,
                    'barang' => $barang,
                    'jumlah' => (int) $item['jumlah'],
                    'harga_satuan' => (float) $detailMasuk->harga_satuan,
                    'keterangan' => $item['keterangan'] ?? null,
                ];
            }

            // 4. Buat header retur keluar
            $returKeluar = ReturKeluar::create([
                'no_transaksi' => $request->no_transaksi,
                'pengguna_id' => auth()->id(),
                'supplier_id' => $request->supplier_id,
                'barang_masuk_id' => $barangMasuk->id,
                'tanggal_retur' => $request->tanggal_retur,
                'no_referensi' => $request->no_referensi,
                'alasan' => $request->alasan,
                'keterangan' => $request->keterangan,
                'status' => 'confirmed',
            ]);

            // 5. Simpan detail dan kurangi stok gudang
            foreach ($validatedItems as $vItem) {
                $subtotal = $vItem['jumlah'] * $vItem['harga_satuan'];

                DetailReturKeluar::create([
                    'retur_keluar_id' => $returKeluar->id,
                    'detail_barang_masuk_id' => $vItem['detail_masuk']->id,
                    'barang_id' => $vItem['barang']->id,
                    'jumlah' => $vItem['jumlah'],
                    'harga_satuan' => $vItem['harga_satuan'],
                    'subtotal' => $subtotal,
                    'keterangan' => $vItem['keterangan'],
                ]);

                // Retur keluar: barang dikembalikan ke supplier -> STOK BERKURANG
                $vItem['barang']->decrement('stok', $vItem['jumlah']);
                $notifikasiService->evaluasiStok($vItem['barang']->id);
            }
        });

        return redirect()->route('retur-keluar.index')
            ->with('success', 'Retur keluar berhasil disimpan dan stok gudang telah dikurangi.');
    }

    /**
     * Tampilkan detail transaksi retur keluar.
     */
    public function show(ReturKeluar $returKeluar)
    {
        $returKeluar->load(['pengguna', 'supplier', 'barangMasuk', 'detail.barang.jenisBarang', 'detail.detailBarangMasuk']);

        return view('retur-keluar.show', compact('returKeluar'));
    }

    /**
     * Batalkan / hapus transaksi retur keluar dan kembalikan stok.
     */
    public function destroy(ReturKeluar $returKeluar, NotifikasiStokService $notifikasiService)
    {
        try {
            DB::transaction(function () use ($returKeluar, $notifikasiService) {
                foreach ($returKeluar->detail as $detail) {
                    // Balikkan efek: kembalikan stok yang sebelumnya dikurangi ke supplier
                    $barang = Barang::where('id', $detail->barang_id)->lockForUpdate()->first();
                    if ($barang) {
                        $barang->increment('stok', $detail->jumlah);
                        $notifikasiService->evaluasiStok($barang->id);
                    }
                }
                $returKeluar->detail()->delete();
                $returKeluar->delete();
            });

            return redirect()->route('retur-keluar.index')
                ->with('success', "Retur keluar '{$returKeluar->no_transaksi}' berhasil dibatalkan dan stok telah dikembalikan ke gudang.");
        } catch (\Throwable $e) {
            return redirect()->route('retur-keluar.index')->with('error', "Gagal membatalkan transaksi retur keluar: {$e->getMessage()}");
        }
    }
}
