@extends('layouts.app')

@section('title', 'Retur Masuk')
@section('page-title', 'Retur Masuk')
@section('breadcrumb', 'SBS Warehouse / Retur Masuk')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Retur Masuk</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Penerimaan pengembalian barang dari pelanggan / penerima distribusi</p>
    </div>
    <a href="{{ route('retur-masuk.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Retur Masuk
    </a>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.12); border:1px solid rgba(34,197,94,0.3); color:#86efac; padding:12px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
    <i class="fas fa-circle-check"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div style="background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; padding:12px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
    <i class="fas fa-circle-exclamation"></i> {{ session('error') }}
</div>
@endif

<!-- FILTER -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('retur-masuk.index') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="flex:1; min-width:200px; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. transaksi / pelanggan / alasan..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <div style="display:flex; align-items:center; gap:6px;">
                <span style="font-size:12px; color:var(--text-muted);">Dari:</span>
                <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="form-control" style="width:145px;">
            </div>
            <div style="display:flex; align-items:center; gap:6px;">
                <span style="font-size:12px; color:var(--text-muted);">Sampai:</span>
                <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="form-control" style="width:145px;">
            </div>
            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
            <a href="{{ route('retur-masuk.index') }}" class="btn btn-secondary"><i class="fas fa-refresh"></i></a>
        </form>
    </div>
</div>

<!-- TABEL -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-rotate-right" style="color:#86efac; margin-right:8px;"></i> Daftar Retur Masuk dari Pelanggan</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th style="min-width:140px;">No. Retur</th>
                    <th style="min-width:105px;">Tanggal</th>
                    <th style="min-width:140px;">Pelanggan</th>
                    <th style="min-width:130px;">Pengeluaran Asal</th>
                    <th style="min-width:250px;">Barang, Kuantitas & Kondisi</th>
                    <th style="min-width:120px; text-align:right;">Total Nilai</th>
                    <th style="min-width:110px;">Petugas</th>
                    <th style="min-width:90px; text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returMasukList as $index => $r)
                <tr>
                    <td style="color:var(--text-muted);">{{ $returMasukList->firstItem() + $index }}</td>
                    <td style="font-family:monospace; font-weight:700; color:var(--accent);">
                        <a href="{{ route('retur-masuk.show', $r->id) }}" style="color:inherit; text-decoration:none;">
                            {{ $r->no_transaksi }}
                        </a>
                        @if($r->alasan)
                            <div style="font-family:inherit; font-weight:normal; font-size:11px; color:var(--text-muted); margin-top:2px;">
                                <i class="fas fa-comment-dots" style="font-size:10px;"></i> {{ Str::limit($r->alasan, 35) }}
                            </div>
                        @endif
                    </td>
                    <td><i class="fas fa-calendar-day" style="font-size:11px; color:var(--text-muted); margin-right:4px;"></i> {{ $r->tanggal_retur->format('d/m/Y') }}</td>
                    <td style="font-weight:600; color:var(--text-primary);">
                        <i class="fas fa-user" style="font-size:11px; color:var(--primary-light); margin-right:4px;"></i>
                        {{ $r->pelanggan ?: ($r->supplier->nama_supplier ?? '-') }}
                    </td>
                    <td>
                        @if($r->barangKeluar)
                            <a href="{{ route('barang-keluar.show', $r->barangKeluar->id) }}" class="badge" style="background:rgba(59,130,246,0.15); color:var(--info); padding:4px 8px; border-radius:6px; text-decoration:none; font-weight:600;">
                                <i class="fas fa-truck-fast"></i> {{ $r->barangKeluar->no_transaksi }}
                            </a>
                        @else
                            <span style="color:var(--text-muted); font-size:12px;">Input Langsung</span>
                        @endif
                    </td>
                    <td>
                        @if($r->detail->isEmpty())
                            <span style="color:var(--text-muted); font-size:12px;">Tidak ada item</span>
                        @elseif($r->detail->count() === 1)
                            @php $d = $r->detail->first(); @endphp
                            <div style="font-size:12.5px;">
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                    <span style="font-weight:600; color:var(--text-primary);">{{ $d->barang->nama_barang ?? '-' }}</span>
                                    <span style="color:var(--text-muted);">&mdash;</span>
                                    <span class="badge {{ $d->kondisi === 'layak' ? 'badge-success' : 'badge-danger' }}" style="font-weight:700; font-size:11px;">
                                        {{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                    </span>
                                    @if($d->kondisi === 'layak')
                                        <span class="badge badge-success" style="font-size:10px; padding:2px 6px;">
                                            <i class="fas fa-check-circle"></i> Layak (Masuk Stok)
                                        </span>
                                    @else
                                        <span class="badge badge-danger" style="font-size:10px; padding:2px 6px;">
                                            <i class="fas fa-triangle-exclamation"></i> Rusak (Afkir)
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div style="display:flex; flex-direction:column; gap:4px;">
                                @foreach($r->detail->take(2) as $d)
                                    <div style="font-size:12px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <span style="color:var(--text-muted); font-size:9px;"><i class="fas fa-circle"></i></span>
                                        <span style="font-weight:600; color:var(--text-primary);">{{ $d->barang->nama_barang ?? '-' }}</span>
                                        <span style="color:var(--text-muted);">&mdash;</span>
                                        <span class="badge {{ $d->kondisi === 'layak' ? 'badge-success' : 'badge-danger' }}" style="font-size:10.5px; padding:1px 6px; font-weight:700;">
                                            {{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                        </span>
                                        @if($d->kondisi === 'layak')
                                            <span class="badge badge-success" style="font-size:9.5px; padding:1px 5px;">Layak</span>
                                        @else
                                            <span class="badge badge-danger" style="font-size:9.5px; padding:1px 5px;">Rusak</span>
                                        @endif
                                    </div>
                                @endforeach
                                @if($r->detail->count() > 2)
                                    <details style="margin-top:2px;">
                                        <summary style="font-size:11px; color:var(--accent); font-weight:600; cursor:pointer; list-style:none;">
                                            <i class="fas fa-chevron-down" style="font-size:9px;"></i> +{{ $r->detail->count() - 2 }} barang lainnya
                                        </summary>
                                        <div style="margin-top:4px; padding-left:8px; border-left:2px solid var(--border); display:flex; flex-direction:column; gap:3px;">
                                            @foreach($r->detail->skip(2) as $d)
                                                <div style="font-size:11.5px; color:var(--text-primary); display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                                                    <span style="color:var(--text-muted);">&bull;</span>
                                                    <span>{{ $d->barang->nama_barang ?? '-' }}</span>
                                                    <span style="color:var(--text-muted);">&mdash;</span>
                                                    <strong style="color:var(--text-primary);">{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}</strong>
                                                    <span class="badge {{ $d->kondisi === 'layak' ? 'badge-success' : 'badge-danger' }}" style="font-size:9px; padding:1px 4px;">
                                                        {{ ucfirst($d->kondisi) }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                    Total: <strong style="color:var(--text-primary);">{{ number_format($r->detail->sum('jumlah'), 0, ',', '.') }}</strong> unit ({{ $r->detail->count() }} jenis)
                                </div>
                            </div>
                        @endif
                    </td>
                    <td style="text-align:right; font-weight:700; color:var(--success);">Rp {{ number_format($r->total, 0, ',', '.') }}</td>
                    <td style="font-size:12.5px; color:var(--text-muted);">
                        <i class="fas fa-user-circle" style="margin-right:4px;"></i> {{ $r->pengguna->nama ?? '-' }}
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex; gap:6px; justify-content:center;">
                            <a href="{{ route('retur-masuk.show', $r->id) }}" class="btn btn-sm btn-secondary" title="Lihat Detail">
                                <i class="fas fa-eye"></i>
                            </a>
                            <form action="{{ route('retur-masuk.destroy', $r->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus retur masuk ini? Stok barang yang sebelumnya berstatus layak akan dikurangi kembali.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" title="Batalkan / Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding:35px; color:var(--text-muted);">
                        Belum ada data retur masuk.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($returMasukList->hasPages())
    <div style="padding:16px 20px; display:flex; justify-content:space-between; align-items:center; border-top:1px solid rgba(255,255,255,0.05);">
        <span>Menampilkan {{ $returMasukList->firstItem() }}-{{ $returMasukList->lastItem() }} dari {{ $returMasukList->total() }} data</span>
        {{ $returMasukList->links() }}
    </div>
    @endif
</div>
@endsection
