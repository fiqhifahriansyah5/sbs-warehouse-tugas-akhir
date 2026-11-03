<?php

namespace App\Http\Controllers;

use App\Models\ReturKeluar;
use App\Models\ReturMasuk;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $supplierList = Supplier::withCount('barang')
            ->when($request->search, function ($q, $search) {
                $q->where('nama_supplier', 'like', "%{$search}%")
                    ->orWhere('kode_supplier', 'like', "%{$search}%")
                    ->orWhere('kontak_person', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10);

        return view('supplier.index', compact('supplierList'));
    }

    public function create()
    {
        $last = Supplier::latest('id')->first();
        $nextNum = $last ? ($last->id + 1) : 1;
        $autoKode = 'SUP-'.str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return view('supplier.create', compact('autoKode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_supplier' => 'required|unique:supplier,kode_supplier|max:50',
            'nama_supplier' => 'required|max:150',
            'kontak_person' => 'nullable|max:100',
            'telepon' => 'nullable|max:20',
            'email' => 'nullable|email|max:100',
            'alamat' => 'nullable',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Supplier::create($validated);

        return redirect()->route('supplier.index')->with('success', 'Data supplier berhasil ditambahkan!');
    }

    public function edit(Supplier $supplier)
    {
        return view('supplier.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'kode_supplier' => 'required|max:50|unique:supplier,kode_supplier,'.$supplier->id,
            'nama_supplier' => 'required|max:150',
            'kontak_person' => 'nullable|max:100',
            'telepon' => 'nullable|max:20',
            'email' => 'nullable|email|max:100',
            'alamat' => 'nullable',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $supplier->update($validated);

        return redirect()->route('supplier.index')->with('success', 'Data supplier berhasil diperbarui!');
    }

    public function destroy(Supplier $supplier)
    {
        $hasRelations = $supplier->barang()->exists()
            || $supplier->barangMasuk()->exists()
            || ReturKeluar::where('supplier_id', $supplier->id)->exists()
            || ReturMasuk::where('supplier_id', $supplier->id)->exists();

        if ($hasRelations) {
            return redirect()->route('supplier.index')->with(
                'error',
                "Supplier '{$supplier->nama_supplier}' tidak dapat dihapus karena memiliki riwayat transaksi pengadaan, retur, atau terhubung dengan katalog barang. Anda dapat menonaktifkan status supplier melalui menu Edit."
            );
        }

        try {
            $supplier->delete();

            return redirect()->route('supplier.index')->with('success', "Supplier '{$supplier->nama_supplier}' berhasil dihapus!");
        } catch (\Throwable $e) {
            return redirect()->route('supplier.index')->with('error', "Gagal menghapus supplier: {$e->getMessage()}");
        }
    }
}
