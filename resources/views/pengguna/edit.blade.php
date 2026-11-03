@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('page-title', 'Edit Pengguna')
@section('breadcrumb', 'SBS Warehouse / Pengaturan / Manajemen Pengguna / Edit')

@section('content')
<div style="max-width:700px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Perbarui Akun: {{ $pengguna->nama }}</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Ubah role, email, status akun, atau atur ulang password</p>
        </div>
        <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:28px;">
            <form action="{{ route('pengguna.update', $pengguna->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Nama Lengkap <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $pengguna->nama) }}" class="form-control" required>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Username Login <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="username" value="{{ old('username', $pengguna->username) }}" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Alamat Email <span style="color:var(--danger)">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $pengguna->email) }}" class="form-control" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" placeholder="Minimal 6 karakter" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>Peran / Role Pengguna <span style="color:var(--danger)">*</span></label>
                        <select name="role" class="form-control" required>
                            <option value="petugas" {{ old('role', $pengguna->role) == 'petugas' ? 'selected' : '' }}>👷 Petugas Gudang (Inbound & Outbound)</option>
                            <option value="admin" {{ old('role', $pengguna->role) == 'admin' ? 'selected' : '' }}>🔑 Administrator (Akses Penuh)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top:10px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $pengguna->is_active) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
                        <span>Akun Aktif (Dapat mengakses sistem)</span>
                    </label>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid var(--border);">
                    <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
