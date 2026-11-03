@extends('layouts.app')

@section('title', 'Tambah Supplier')
@section('page-title', 'Tambah Supplier')
@section('breadcrumb', 'SBS Warehouse / Master Data / Supplier / Tambah')

@section('content')
<div style="max-width:800px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Formulir Pendaftaran Supplier</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Daftarkan rekanan pemasok baru untuk pengadaan inventaris gudang</p>
        </div>
        <a href="{{ route('supplier.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:28px;">
            <form action="{{ route('supplier.store') }}" method="POST">
                @csrf
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Kode Supplier <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="kode_supplier" value="{{ old('kode_supplier', $autoKode) }}" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Nama Perusahaan / Supplier <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="nama_supplier" value="{{ old('nama_supplier') }}" placeholder="PT / CV / UD ..." class="form-control" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Kontak Person (PIC)</label>
                        <input type="text" name="kontak_person" value="{{ old('kontak_person') }}" placeholder="Nama PIC" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>No. Telepon / HP</label>
                        <input type="text" name="telepon" value="{{ old('telepon') }}" placeholder="08xxxxxxxxxx" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="email@vendor.com" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label>Alamat Lengkap Kantor / Gudang Supplier</label>
                    <textarea name="alamat" rows="3" class="form-control" placeholder="Jl. Raya industri...">{{ old('alamat') }}</textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid var(--border);">
                    <a href="{{ route('supplier.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-floppy-disk"></i> Simpan Supplier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
