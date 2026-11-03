<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\Supplier;
use App\Services\NotifikasiStokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::with(['jenisBarang', 'pengendalianPersediaan' => fn ($q) => $q->latest()])
            ->when($request->search, function ($q, $search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%");
            })
            ->when($request->jenis_id, function ($q, $jenisId) {
                $q->where('jenis_barang_id', $jenisId);
            });

        $barangList = $query->latest()->paginate(10)->withQueryString();
        $kategoriList = JenisBarang::all();

        return view('barang.index', compact('barangList', 'kategoriList'));
    }

    public function create()
    {
        $kategoriList = JenisBarang::all();
        $supplierList = Supplier::where('is_active', true)->get();
        $daftarSatuan = Barang::DAFTAR_SATUAN;

        // Generate auto kode barang
        $last = Barang::latest('id')->first();
        $nextNum = $last ? ($last->id + 1) : 1;
        $autoKode = 'SBS-PRD-'.str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return view('barang.create', compact('kategoriList', 'supplierList', 'autoKode', 'daftarSatuan'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_barang' => 'required|unique:barang,kode_barang|max:50',
            'jenis_barang_id' => 'required|exists:jenis_barang,id',
            'nama_barang' => 'required|max:150',
            'satuan' => 'required|max:30',
            'kemasan' => 'nullable|max:50',
            'stok' => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
            'lead_time' => 'required|integer|min:1',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'lokasi_rak' => 'nullable|max:50',
            'deskripsi' => 'nullable',
            'foto' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        // Aturan Master Barang: Satu jenis barang hanya boleh memiliki satu data master barang
        // berdasarkan identitas nama_barang, jenis_barang_id, dan satuan.
        $existing = Barang::where('nama_barang', $validated['nama_barang'])
            ->where('jenis_barang_id', $validated['jenis_barang_id'])
            ->where('satuan', $validated['satuan'])
            ->first();

        if ($existing) {
            return back()->withInput()->withErrors([
                'nama_barang' => "Barang '{$validated['nama_barang']}' dengan jenis dan satuan yang sama sudah terdaftar (Kode: {$existing->kode_barang}). Gunakan master barang yang sudah ada.",
            ]);
        }

        $barang = Barang::create($validated);

        if ($request->filled('supplier_id')) {
            $barang->supplier()->attach($request->supplier_id, [
                'harga_beli' => $validated['harga_beli'],
                'lead_time' => $validated['lead_time'],
                'is_primary' => true,
            ]);
        }

        return redirect()->route('barang.index')->with('success', "Barang {$barang->nama_barang} berhasil ditambahkan!");
    }

    public function show(Barang $barang)
    {
        $barang->load([
            'jenisBarang',
            'supplierUtama',
            'pengendalianPersediaan' => fn ($q) => $q->latest(),
            'notifikasi' => fn ($q) => $q->latest()->take(5),
        ]);

        $latestPengendalian = $barang->pengendalianPersediaan->first();

        return view('barang.show', compact('barang', 'latestPengendalian'));
    }

    public function edit(Barang $barang)
    {
        $kategoriList = JenisBarang::all();
        $supplierList = Supplier::where('is_active', true)->get();
        $currentSupplier = $barang->supplierUtama->first();
        $daftarSatuan = Barang::DAFTAR_SATUAN;

        return view('barang.edit', compact('barang', 'kategoriList', 'supplierList', 'currentSupplier', 'daftarSatuan'));
    }

    public function update(Request $request, Barang $barang, NotifikasiStokService $notifikasiService)
    {
        $validated = $request->validate([
            'kode_barang' => 'required|max:30|unique:barang,kode_barang,'.$barang->id,
            'jenis_barang_id' => 'required|exists:jenis_barang,id',
            'nama_barang' => 'required|max:150',
            'satuan' => 'required|max:30',
            'kemasan' => 'nullable|max:50',
            'stok' => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
            'lead_time' => 'required|integer|min:1',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'lokasi_rak' => 'nullable|max:50',
            'deskripsi' => 'nullable',
            'foto' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            if ($barang->foto) {
                Storage::disk('public')->delete($barang->foto);
            }
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        // Aturan Master Barang: Cegah duplikasi nama, jenis, dan satuan ke master lain
        $existing = Barang::where('nama_barang', $validated['nama_barang'])
            ->where('jenis_barang_id', $validated['jenis_barang_id'])
            ->where('satuan', $validated['satuan'])
            ->where('id', '!=', $barang->id)
            ->first();

        if ($existing) {
            return back()->withInput()->withErrors([
                'nama_barang' => "Barang '{$validated['nama_barang']}' dengan jenis dan satuan yang sama sudah terdaftar (Kode: {$existing->kode_barang}).",
            ]);
        }

        $barang->update($validated);

        if ($request->filled('supplier_id')) {
            $barang->supplier()->sync([
                $request->supplier_id => [
                    'harga_beli' => $validated['harga_beli'],
                    'lead_time' => $validated['lead_time'],
                    'is_primary' => true,
                ],
            ]);
        }

        // Evaluasi notifikasi stok jika stok atau stok_minimum berubah
        $notifikasiService->evaluasiStok($barang->id);

        return redirect()->route('barang.index')->with('success', "Data barang {$barang->nama_barang} berhasil diperbarui!");
    }

    public function destroy(Barang $barang)
    {
        $nama = $barang->nama_barang;

        // Cek jika barang memiliki riwayat transaksi riil
        if ($barang->detailBarangMasuk()->exists() || $barang->detailBarangKeluar()->exists() || $barang->detailReturMasuk()->exists() || $barang->detailReturKeluar()->exists() || $barang->detailAdjustment()->exists()) {
            return redirect()->route('barang.index')->with('error', "Barang '{$nama}' tidak dapat dihapus karena sudah memiliki riwayat transaksi (masuk/keluar/retur/adjustment). Anda dapat menonaktifkannya melalui tombol Edit.");
        }

        try {
            if ($barang->foto) {
                Storage::disk('public')->delete($barang->foto);
            }

            $barang->supplier()->detach();
            $barang->peramalan()->delete();
            $barang->pengendalianPersediaan()->delete();
            $barang->notifikasi()->delete();
            $barang->delete();

            return redirect()->route('barang.index')->with('success', "Barang '{$nama}' berhasil dihapus dari sistem!");
        } catch (\Throwable $e) {
            return redirect()->route('barang.index')->with('error', "Gagal menghapus barang '{$nama}': {$e->getMessage()}");
        }
    }
}
