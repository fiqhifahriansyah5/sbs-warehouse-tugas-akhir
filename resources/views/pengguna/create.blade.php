@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('page-title', 'Tambah Pengguna Baru')
@section('breadcrumb', 'SBS Warehouse / Pengaturan / Manajemen Pengguna / Tambah')

@section('content')
<div style="max-width:700px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Formulir Tambah Pengguna</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Buat akun login baru untuk petugas operasional atau administrator</p>
        </div>
        <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:28px;">
            <form action="{{ route('pengguna.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>Nama Lengkap <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Ahmad Fauzi" class="form-control" required>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Username Login <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="username" value="{{ old('username') }}" placeholder="ahmad123" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Alamat Email <span style="color:var(--danger)">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="ahmad@sbs.co.id" class="form-control" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Password Akun <span style="color:var(--danger)">*</span></label>
                        <input type="password" name="password" placeholder="Minimal 6 karakter" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Peran / Role Pengguna <span style="color:var(--danger)">*</span></label>
                        <select name="role" class="form-control" required>
                            <option value="petugas" {{ old('role') == 'petugas' ? 'selected' : '' }}>👷 Petugas Gudang (Inbound & Outbound)</option>
                            <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>🔑 Administrator (Akses Penuh)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top:10px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" checked style="accent-color:var(--primary); width:16px; height:16px;">
                        <span>Aktifkan akun ini segera agar dapat login</span>
                    </label>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid var(--border);">
                    <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-floppy-disk"></i> Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
