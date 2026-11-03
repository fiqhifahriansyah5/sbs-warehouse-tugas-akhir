@extends('layouts.app')

@section('title', 'Data Barang')
@section('page-title', 'Master Data Barang')
@section('breadcrumb', 'SBS Warehouse / Master Data / Data Barang')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Katalog Barang Gudang CV SBS</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Daftar lengkap inventaris produk minyak herbal dan komoditas pergudangan</p>
    </div>
    @if(auth()->user()->isAdmin())
    <a href="{{ route('barang.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Barang Baru
    </a>
    @endif
</div>

<!-- FILTER & SEARCH BAR -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('barang.index') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="flex:1; min-width:240px; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama barang atau kode..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <div style="min-width:200px;">
                <select name="jenis_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $kat)
                        <option value="{{ $kat->id }}" {{ request('jenis_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama_jenis }} ({{ $kat->kode_jenis }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-filter"></i> Filter
            </button>
            @if(request('search') || request('jenis_id'))
                <a href="{{ route('barang.index') }}" class="btn btn-secondary" title="Reset Filter">
                    <i class="fas fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>
</div>

<!-- TABEL BARANG -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-boxes-stacked" style="color:var(--primary-light); margin-right:8px;"></i> Daftar Inventaris ({{ $barangList->total() }} Item)</h3>
        <span style="font-size:12px; color:var(--text-muted);">Menampilkan halaman {{ $barangList->currentPage() }} dari {{ $barangList->lastPage() }}</span>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Kemasan</th>
                    <th>Stok</th>
                    <th>SS / ROP</th>
                    <th title="Stok Minimum Manual (Referensi Internal)">Min (Ref)</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Status</th>
                    @if(auth()->user()->isAdmin())
                    <th style="text-align:right;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($barangList as $index => $item)
                <tr>
                    <td style="color:var(--text-muted);">{{ $barangList->firstItem() + $index }}</td>
                    <td>
                        <span style="font-family:monospace; font-weight:700; color:var(--accent);">
                            {{ $item->kode_barang }}
                        </span>
                    </td>
                    <td>
                        <div style="font-weight:600; color:var(--text-primary);">{{ $item->nama_barang }}</div>
                        @if($item->lokasi_rak)
                            <div style="font-size:11px; color:var(--text-muted);"><i class="fas fa-location-dot"></i> Rak: {{ $item->lokasi_rak }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-primary">{{ $item->jenisBarang->nama_jenis ?? '-' }}</span>
                    </td>
                    <td>{{ $item->kemasan ?: '-' }}</td>
                    <td>
                        <span style="font-size:15px; font-weight:800; color:{{ in_array($item->status_stok, ['habis', 'kritis']) ? 'var(--danger)' : (in_array($item->status_stok, ['menipis', 'warning']) ? 'var(--warning)' : 'var(--text-primary)') }};">
                            {{ number_format($item->stok) }}
                        </span>
                        <span style="font-size:11px; color:var(--text-muted);">{{ $item->satuan }}</span>
                    </td>
                    <td>
                        @php $p = $item->latest_pengendalian; @endphp
                        @if($p)
                            <div style="font-size:11.5px; font-weight:600; color:var(--primary-light);">SS: {{ number_format($p->safety_stock) }}</div>
                            <div style="font-size:11px; font-weight:600; color:var(--accent);">ROP: {{ number_format($p->reorder_point) }}</div>
                        @else
                            <span style="font-size:11px; color:var(--text-muted);">-</span>
                        @endif
                    </td>
                    <td style="color:var(--text-muted); font-size:12px;">{{ number_format($item->stok_minimum) }}</td>
                    <td>Rp {{ number_format($item->harga_beli, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->harga_jual, 0, ',', '.') }}</td>
                    <td>
                        @if($item->status_stok === 'habis')
                            <span class="badge badge-danger" style="background:rgba(239,68,68,0.25); color:#f87171;"><i class="fas fa-ban"></i> Habis</span>
                        @elseif($item->status_stok === 'kritis')
                            <span class="badge badge-danger"><i class="fas fa-circle-exclamation"></i> Kritis</span>
                        @elseif(in_array($item->status_stok, ['menipis', 'warning']))
                            <span class="badge badge-warning"><i class="fas fa-triangle-exclamation"></i> Menipis</span>
                        @else
                            <span class="badge badge-success"><i class="fas fa-check"></i> Aman</span>
                        @endif
                    </td>
                    @if(auth()->user()->isAdmin())
                    <td style="text-align:right;">
                        <div style="display:inline-flex; gap:6px;">
                            <a href="{{ route('barang.edit', $item->id) }}" class="btn btn-secondary btn-sm" title="Edit Barang">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('{{ route('barang.destroy', $item->id) }}', 'Apakah Anda yakin ingin menghapus barang {{ addslashes($item->nama_barang) }}?')" title="Hapus Barang">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="11" style="text-align:center; padding:40px; color:var(--text-muted);">
                        <i class="fas fa-box-open" style="font-size:36px; margin-bottom:12px; display:block; opacity:0.5;"></i>
                        Belum ada data barang yang sesuai dengan kriteria pencarian.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($barangList->hasPages())
    <div class="pagination-bar">
        <div>Menampilkan {{ $barangList->firstItem() }} - {{ $barangList->lastItem() }} dari total {{ $barangList->total() }} barang</div>
        <div>{{ $barangList->links() }}</div>
    </div>
    @endif
</div>
@endsection
