@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page-title', 'Manajemen Pengguna')
@section('breadcrumb', 'SBS Warehouse / Pengaturan / Manajemen Pengguna')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Hak Akses & Akun Pengguna</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Kelola akun petugas operasional gudang dan administrator sistem CV SBS</p>
    </div>
    <a href="{{ route('pengguna.create') }}" class="btn btn-primary">
        <i class="fas fa-user-plus"></i> Tambah Pengguna Baru
    </a>
</div>

<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-users-gear" style="color:var(--primary-light); margin-right:8px;"></i> Daftar Akun Pengguna ({{ $penggunaList->total() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Alamat Email</th>
                    <th>Role / Peran</th>
                    <th>Status Akun</th>
                    <th>Terdaftar</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($penggunaList as $index => $u)
                <tr>
                    <td style="color:var(--text-muted);">{{ $penggunaList->firstItem() + $index }}</td>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:34px; height:34px; border-radius:8px; background:linear-gradient(135deg, var(--primary), var(--accent)); display:flex; align-items:center; justify-content:center; font-weight:700; color:white; font-size:13px;">
                                {{ strtoupper(substr($u->nama, 0, 1)) }}
                            </div>
                            <div>
                                <div style="font-weight:600; color:var(--text-primary);">
                                    {{ $u->nama }}
                                    @if($u->id === auth()->id())
                                        <span class="badge badge-info" style="font-size:10px; margin-left:4px;">Anda</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span style="font-family:monospace; color:var(--text-light);">{{ $u->username }}</span>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @if($u->role === 'admin')
                            <span class="badge badge-primary"><i class="fas fa-key"></i> Administrator</span>
                        @else
                            <span class="badge badge-info"><i class="fas fa-dolly"></i> Petugas Gudang</span>
                        @endif
                    </td>
                    <td>
                        @if($u->is_active)
                            <span class="badge badge-success"><i class="fas fa-check"></i> Aktif</span>
                        @else
                            <span class="badge badge-danger">Nonaktif</span>
                        @endif
                    </td>
                    <td style="font-size:12px; color:var(--text-muted);">{{ $u->created_at->format('d/m/Y') }}</td>
                    <td style="text-align:right;">
                        <div style="display:inline-flex; gap:6px;">
                            <a href="{{ route('pengguna.edit', $u->id) }}" class="btn btn-secondary btn-sm" title="Edit Akun">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            @if($u->id !== auth()->id())
                            <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('{{ route('pengguna.destroy', $u->id) }}', 'Apakah Anda yakin ingin menghapus akun {{ addslashes($u->nama) }}?')" title="Hapus Pengguna">
                                <i class="fas fa-trash-can"></i>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($penggunaList->hasPages())
    <div class="pagination-bar">
        <div>Menampilkan {{ $penggunaList->firstItem() }} - {{ $penggunaList->lastItem() }} dari {{ $penggunaList->total() }} akun</div>
        <div>{{ $penggunaList->links() }}</div>
    </div>
    @endif
</div>
@endsection
