<?php

namespace App\Http\Controllers;

use App\Models\JenisBarang;
use Illuminate\Http\Request;

class JenisBarangController extends Controller
{
    public function index(Request $request)
    {
        $jenisBarangList = JenisBarang::withCount('barang')
            ->when($request->search, function ($q, $search) {
                $q->where('nama_jenis', 'like', "%{$search}%")
                    ->orWhere('kode_jenis', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10);

        return view('jenis-barang.index', compact('jenisBarangList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_jenis' => 'required|unique:jenis_barang,kode_jenis|max:20',
            'nama_jenis' => 'required|max:100',
            'keterangan' => 'nullable|max:255',
        ]);

        JenisBarang::create($validated);

        return redirect()->route('jenis-barang.index')->with('success', 'Jenis barang berhasil ditambahkan!');
    }

    public function update(Request $request, JenisBarang $jenisBarang)
    {
        $validated = $request->validate([
            'kode_jenis' => 'required|max:20|unique:jenis_barang,kode_jenis,'.$jenisBarang->id,
            'nama_jenis' => 'required|max:100',
            'keterangan' => 'nullable|max:255',
        ]);

        $jenisBarang->update($validated);

        return redirect()->route('jenis-barang.index')->with('success', 'Jenis barang berhasil diperbarui!');
    }

    public function destroy(JenisBarang $jenisBarang)
    {
        if ($jenisBarang->barang()->count() > 0) {
            return redirect()->route('jenis-barang.index')->with('error', "Tidak dapat menghapus jenis barang '{$jenisBarang->nama_jenis}' karena masih memiliki data barang terkait.");
        }

        try {
            $jenisBarang->delete();

            return redirect()->route('jenis-barang.index')->with('success', "Jenis barang '{$jenisBarang->nama_jenis}' berhasil dihapus!");
        } catch (\Throwable $e) {
            return redirect()->route('jenis-barang.index')->with('error', "Gagal menghapus jenis barang: {$e->getMessage()}");
        }
    }
}
