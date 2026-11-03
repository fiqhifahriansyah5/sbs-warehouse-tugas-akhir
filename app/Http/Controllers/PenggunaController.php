<?php

namespace App\Http\Controllers;

use App\Models\Adjustment;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\PengendalianPersediaan;
use App\Models\Pengguna;
use App\Models\Peramalan;
use App\Models\ReturKeluar;
use App\Models\ReturMasuk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $penggunaList = Pengguna::when($request->search, function ($q, $search) {
            $q->where('nama', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        })
            ->latest()
            ->paginate(10);

        return view('pengguna.index', compact('penggunaList'));
    }

    public function create()
    {
        return view('pengguna.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|max:100',
            'username' => 'required|unique:pengguna,username|max:50',
            'email' => 'required|email|unique:pengguna,email|max:100',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,petugas',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $request->boolean('is_active', true);

        Pengguna::create($validated);

        return redirect()->route('pengguna.index')->with('success', 'Akun pengguna berhasil dibuat!');
    }

    public function edit(Pengguna $pengguna)
    {
        return view('pengguna.edit', compact('pengguna'));
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $validated = $request->validate([
            'nama' => 'required|max:100',
            'username' => 'required|max:50|unique:pengguna,username,'.$pengguna->id,
            'email' => 'required|email|max:100|unique:pengguna,email,'.$pengguna->id,
            'password' => 'nullable|min:6',
            'role' => 'required|in:admin,petugas',
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        $pengguna->update($validated);

        return redirect()->route('pengguna.index')->with('success', 'Data pengguna berhasil diperbarui!');
    }

    public function destroy(Pengguna $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return redirect()->route('pengguna.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $hasTransactions = BarangMasuk::where('pengguna_id', $pengguna->id)->exists()
            || BarangKeluar::where('pengguna_id', $pengguna->id)->exists()
            || Adjustment::where('pengguna_id', $pengguna->id)->exists()
            || ReturMasuk::where('pengguna_id', $pengguna->id)->exists()
            || ReturKeluar::where('pengguna_id', $pengguna->id)->exists()
            || Peramalan::where('pengguna_id', $pengguna->id)->exists()
            || PengendalianPersediaan::where('pengguna_id', $pengguna->id)->exists();

        if ($hasTransactions) {
            return redirect()->route('pengguna.index')->with(
                'error',
                "Pengguna '{$pengguna->nama}' tidak dapat dihapus karena memiliki riwayat aktivitas atau transaksi dalam sistem. Anda dapat menonaktifkan akun tersebut melalui menu Edit."
            );
        }

        try {
            $pengguna->delete();

            return redirect()->route('pengguna.index')->with('success', "Pengguna '{$pengguna->nama}' berhasil dihapus!");
        } catch (\Throwable $e) {
            return redirect()->route('pengguna.index')->with('error', "Gagal menghapus pengguna: {$e->getMessage()}");
        }
    }
}
