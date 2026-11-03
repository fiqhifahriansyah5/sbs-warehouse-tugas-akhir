@extends('layouts.app')

@section('title', 'Supplier')
@section('page-title', 'Mitra Supplier')
@section('breadcrumb', 'SBS Warehouse / Master Data / Supplier')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Pemasok & Vendor Rekanan</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Daftar supplier distributor minyak atsiri dan bahan baku CV SBS</p>
    </div>
    @if(auth()->user()->isAdmin())
    <a href="{{ route('supplier.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Supplier Baru
    </a>
    @endif
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('supplier.index') }}" style="display:flex; gap:12px; align-items:center;">
            <div style="flex:1; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama supplier, kode, kontak person..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-filter"></i> Cari
            </button>
            @if(request('search'))
                <a href="{{ route('supplier.index') }}" class="btn btn-secondary" title="Reset">
                    <i class="fas fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>
</div>

<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-truck" style="color:var(--accent); margin-right:8px;"></i> Daftar Supplier ({{ $supplierList->total() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Kode</th>
                    <th>Nama Supplier</th>
                    <th>Kontak Person</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th>Pasokan</th>
                    @if(auth()->user()->isAdmin())
                    <th style="text-align:right;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($supplierList as $index => $s)
                <tr>
                    <td style="color:var(--text-muted);">{{ $supplierList->firstItem() + $index }}</td>
                    <td>
                        <span style="font-family:monospace; font-weight:700; color:var(--primary-light);">
                            {{ $s->kode_supplier }}
                        </span>
                    </td>
                    <td style="font-weight:600; color:var(--text-primary);">{{ $s->nama_supplier }}</td>
                    <td><i class="fas fa-user" style="font-size:11px; color:var(--text-muted); margin-right:4px;"></i> {{ $s->kontak_person ?: '-' }}</td>
                    <td><i class="fas fa-phone" style="font-size:11px; color:var(--text-muted); margin-right:4px;"></i> {{ $s->telepon ?: '-' }}</td>
                    <td>{{ $s->email ?: '-' }}</td>
                    <td style="font-size:12.5px; color:var(--text-muted); max-width:220px;">{{ $s->alamat ?: '-' }}</td>
                    <td>
                        <span class="badge badge-primary">{{ $s->barang_count }} Barang</span>
                    </td>
                    @if(auth()->user()->isAdmin())
                    <td style="text-align:right;">
                        <div style="display:inline-flex; gap:6px;">
                            <a href="{{ route('supplier.edit', $s->id) }}" class="btn btn-secondary btn-sm" title="Edit Supplier">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('{{ route('supplier.destroy', $s->id) }}', 'Apakah Anda yakin ingin menghapus supplier {{ addslashes($s->nama_supplier) }}?')" title="Hapus Supplier">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding:30px; color:var(--text-muted);">
                        Belum ada data supplier.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($supplierList->hasPages())
    <div class="pagination-bar">
        <div>Menampilkan {{ $supplierList->firstItem() }} - {{ $supplierList->lastItem() }} dari total {{ $supplierList->total() }} supplier</div>
        <div>{{ $supplierList->links() }}</div>
    </div>
    @endif
</div>
@endsection
