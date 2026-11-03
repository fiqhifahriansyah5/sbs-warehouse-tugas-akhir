@extends('layouts.app')

@section('title', 'Adjustment Stok')
@section('page-title', 'Adjustment Stok')
@section('breadcrumb', 'SBS Warehouse / Adjustment Stok')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Adjustment Stok</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Penyesuaian stok barang karena selisih opname, kerusakan, atau kehilangan</p>
    </div>
    <a href="{{ route('adjustment.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Adjustment
    </a>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.12); border:1px solid rgba(34,197,94,0.3); color:#86efac; padding:12px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
    <i class="fas fa-circle-check"></i> {{ session('success') }}
</div>
@endif

<!-- FILTER -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('adjustment.index') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="flex:1; min-width:200px; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. transaksi / alasan..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <select name="jenis" class="form-control" style="width:180px;" onchange="this.form.submit()">
                <option value="">-- Semua Jenis --</option>
                <option value="penambahan" {{ request('jenis') === 'penambahan' ? 'selected' : '' }}>Penambahan</option>
                <option value="pengurangan" {{ request('jenis') === 'pengurangan' ? 'selected' : '' }}>Pengurangan</option>
            </select>
            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="form-control" style="width:160px;">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="form-control" style="width:160px;">
            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
            <a href="{{ route('adjustment.index') }}" class="btn btn-secondary"><i class="fas fa-refresh"></i></a>
        </form>
    </div>
</div>

<!-- TABEL -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-sliders" style="color:var(--warning); margin-right:8px;"></i> Daftar Adjustment Stok</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th style="min-width:140px;">No. Transaksi</th>
                    <th style="min-width:105px;">Tanggal</th>
                    <th style="min-width:125px;">Tipe</th>
                    <th style="min-width:260px;">Barang & Perubahan Stok</th>
                    <th style="min-width:140px;">Alasan</th>
                    <th style="min-width:110px;">Petugas</th>
                    <th style="min-width:90px; text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($adjustmentList as $index => $adj)
                <tr>
                    <td style="color:var(--text-muted);">{{ $adjustmentList->firstItem() + $index }}</td>
                    <td style="font-family:monospace; font-weight:700; color:var(--accent);">
                        <a href="{{ route('adjustment.show', $adj->id) }}" style="color:inherit; text-decoration:none;">
                            {{ $adj->no_transaksi }}
                        </a>
                    </td>
                    <td><i class="fas fa-calendar-day" style="font-size:11px; color:var(--text-muted); margin-right:4px;"></i> {{ $adj->tanggal_adjustment->format('d/m/Y') }}</td>
                    <td>
                        @if($adj->jenis === 'penambahan')
                            <span class="badge badge-success"><i class="fas fa-plus"></i> Penambahan</span>
                        @else
                            <span class="badge badge-danger"><i class="fas fa-minus"></i> Pengurangan</span>
                        @endif
                    </td>
                    <td>
                        @if($adj->detail->isEmpty())
                            <span style="color:var(--text-muted); font-size:12px;">Tidak ada item</span>
                        @elseif($adj->detail->count() === 1)
                            @php $d = $adj->detail->first(); @endphp
                            <div style="font-size:12.5px;">
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                    <span style="font-weight:600; color:var(--text-primary);">{{ $d->barang->nama_barang ?? '-' }}</span>
                                    <span style="color:var(--text-muted);">&mdash;</span>
                                    <span class="badge {{ $adj->jenis === 'penambahan' ? 'badge-success' : 'badge-danger' }}" style="font-weight:700; font-size:11px;">
                                        {{ $adj->jenis === 'penambahan' ? '+' : '-' }}{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                    </span>
                                </div>
                                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                    Stok: <strong>{{ number_format($d->stok_sebelum, 0, ',', '.') }}</strong>
                                    <i class="fas fa-arrow-right" style="font-size:9px; margin:0 3px;"></i>
                                    Sesudah: <strong style="color:var(--text-primary);">{{ number_format($d->stok_sesudah, 0, ',', '.') }}</strong> {{ $d->barang->satuan ?? 'unit' }}
                                </div>
                            </div>
                        @else
                            <div style="display:flex; flex-direction:column; gap:6px;">
                                @foreach($adj->detail->take(2) as $d)
                                    <div style="font-size:12px;">
                                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                            <span style="color:var(--text-muted); font-size:9px;"><i class="fas fa-circle"></i></span>
                                            <span style="font-weight:600; color:var(--text-primary);">{{ $d->barang->nama_barang ?? '-' }}</span>
                                            <span style="color:var(--text-muted);">&mdash;</span>
                                            <span class="badge {{ $adj->jenis === 'penambahan' ? 'badge-success' : 'badge-danger' }}" style="font-size:10.5px; padding:1px 6px; font-weight:700;">
                                                {{ $adj->jenis === 'penambahan' ? '+' : '-' }}{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                            </span>
                                        </div>
                                        <div style="font-size:10.5px; color:var(--text-muted); padding-left:14px; margin-top:1px;">
                                            Stok: {{ number_format($d->stok_sebelum, 0, ',', '.') }} &rarr; <strong style="color:var(--text-primary);">{{ number_format($d->stok_sesudah, 0, ',', '.') }}</strong> {{ $d->barang->satuan ?? 'unit' }}
                                        </div>
                                    </div>
                                @endforeach
                                @if($adj->detail->count() > 2)
                                    <details style="margin-top:2px;">
                                        <summary style="font-size:11px; color:var(--accent); font-weight:600; cursor:pointer; list-style:none;">
                                            <i class="fas fa-chevron-down" style="font-size:9px;"></i> +{{ $adj->detail->count() - 2 }} barang lainnya
                                        </summary>
                                        <div style="margin-top:4px; padding-left:8px; border-left:2px solid var(--border); display:flex; flex-direction:column; gap:4px;">
                                            @foreach($adj->detail->skip(2) as $d)
                                                <div style="font-size:11.5px; color:var(--text-primary);">
                                                    &bull; {{ $d->barang->nama_barang ?? '-' }} &mdash;
                                                    <strong style="color:{{ $adj->jenis === 'penambahan' ? 'var(--success)' : 'var(--danger)' }};">
                                                        {{ $adj->jenis === 'penambahan' ? '+' : '-' }}{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                                    </strong>
                                                    <span style="font-size:10.5px; color:var(--text-muted);">
                                                        ({{ number_format($d->stok_sebelum, 0, ',', '.') }} &rarr; {{ number_format($d->stok_sesudah, 0, ',', '.') }})
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                    Total: <strong style="color:var(--text-primary);">{{ number_format($adj->detail->sum('jumlah'), 0, ',', '.') }}</strong> unit ({{ $adj->detail->count() }} jenis)
                                </div>
                            </div>
                        @endif
                    </td>
                    <td style="font-size:12.5px;">{{ $adj->alasan ?: '-' }}</td>
                    <td style="font-size:12.5px; color:var(--text-muted);">
                        <i class="fas fa-user-circle" style="margin-right:4px;"></i> {{ $adj->pengguna->nama ?? '-' }}
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex; gap:6px; justify-content:center;">
                            <a href="{{ route('adjustment.show', $adj->id) }}" class="btn btn-sm btn-secondary" title="Detail">
                                <i class="fas fa-eye"></i>
                            </a>
                            <form action="{{ route('adjustment.destroy', $adj->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus adjustment ini? Stok barang akan dikembalikan ke kondisi semula.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:35px; color:var(--text-muted);">
                        Belum ada data adjustment stok.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($adjustmentList->hasPages())
    <div class="pagination-bar">
        <span>Menampilkan {{ $adjustmentList->firstItem() }}–{{ $adjustmentList->lastItem() }} dari {{ $adjustmentList->total() }} data</span>
        {{ $adjustmentList->links() }}
    </div>
    @endif
</div>
@endsection
