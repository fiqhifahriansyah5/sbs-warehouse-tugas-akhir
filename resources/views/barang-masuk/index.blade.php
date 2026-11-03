@extends('layouts.app')

@section('title', 'Barang Masuk')
@section('page-title', 'Transaksi Barang Masuk')
@section('breadcrumb', 'SBS Warehouse / Transaksi / Barang Masuk')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Penerimaan Inventaris Gudang (Inbound)</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Catatan pasokan barang masuk dari supplier ke gudang CV SBS</p>
    </div>
    <a href="{{ route('barang-masuk.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Catat Barang Masuk
    </a>
</div>

<!-- FILTER BAR -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('barang-masuk.index') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="flex:1; min-width:200px; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. Transaksi, Surat Jalan, Supplier..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Dari:</span>
                <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="form-control" style="width:160px;">
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Sampai:</span>
                <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="form-control" style="width:160px;">
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-filter"></i> Filter
            </button>
            @if(request('search') || request('tanggal_dari') || request('tanggal_sampai'))
                <a href="{{ route('barang-masuk.index') }}" class="btn btn-secondary" title="Reset">
                    <i class="fas fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>
</div>

<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-arrow-down-to-line" style="color:var(--success); margin-right:8px;"></i> Riwayat Barang Masuk ({{ $barangMasukList->total() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th style="min-width:140px;">No. Transaksi</th>
                    <th style="min-width:105px;">Tanggal</th>
                    <th style="min-width:140px;">Supplier</th>
                    <th style="min-width:240px;">Barang & Jumlah Masuk</th>
                    <th style="min-width:120px; text-align:right;">Total Nominal</th>
                    <th style="min-width:110px;">Petugas</th>
                    <th style="min-width:110px; text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($barangMasukList as $index => $item)
                <tr>
                    <td style="color:var(--text-muted);">{{ $barangMasukList->firstItem() + $index }}</td>
                    <td>
                        <a href="{{ route('barang-masuk.show', $item->id) }}" style="font-family:monospace; font-weight:700; color:var(--accent); text-decoration:none;">
                            {{ $item->no_transaksi }}
                        </a>
                        @if($item->returKeluar->isNotEmpty())
                            <div style="margin-top:2px;">
                                <span class="badge badge-warning" style="font-size:10px; padding:2px 6px;" title="Terdapat {{ $item->returKeluar->count() }} transaksi retur keluar">
                                    <i class="fas fa-rotate-right"></i> Ada Retur ({{ $item->returKeluar->count() }})
                                </span>
                            </div>
                        @endif
                        @if($item->no_surat_jalan)
                            <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                <i class="fas fa-file-lines" style="font-size:10px;"></i> SJ: {{ $item->no_surat_jalan }}
                            </div>
                        @endif
                    </td>
                    <td><i class="fas fa-calendar-day" style="font-size:11px; color:var(--text-muted); margin-right:4px;"></i> {{ $item->tanggal_masuk->format('d/m/Y') }}</td>
                    <td style="font-weight:600; color:var(--text-primary);">
                        <i class="fas fa-building" style="font-size:11px; color:var(--primary-light); margin-right:4px;"></i>
                        {{ $item->supplier->nama_supplier ?? '-' }}
                    </td>
                    <td>
                        @if($item->detail->isEmpty())
                            <span style="color:var(--text-muted); font-size:12px;">Tidak ada item</span>
                        @elseif($item->detail->count() === 1)
                            @php $d = $item->detail->first(); @endphp
                            <div style="font-size:12.5px;">
                                <span style="font-weight:600; color:var(--text-primary);">{{ $d->barang->nama_barang ?? '-' }}</span>
                                <span style="color:var(--text-muted); margin:0 4px;">&mdash;</span>
                                <span class="badge badge-success" style="font-weight:700; font-size:11px;">
                                    +{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                </span>
                            </div>
                        @else
                            <div style="display:flex; flex-direction:column; gap:4px;">
                                @foreach($item->detail->take(2) as $d)
                                    <div style="font-size:12px; display:flex; align-items:center; gap:6px;">
                                        <span style="color:var(--success); font-size:9px;"><i class="fas fa-circle-check"></i></span>
                                        <span style="font-weight:600; color:var(--text-primary);">{{ $d->barang->nama_barang ?? '-' }}</span>
                                        <span style="color:var(--text-muted);">&mdash;</span>
                                        <span class="badge badge-success" style="font-size:10.5px; padding:1px 6px; font-weight:700;">
                                            +{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}
                                        </span>
                                    </div>
                                @endforeach
                                @if($item->detail->count() > 2)
                                    <details style="margin-top:2px;">
                                        <summary style="font-size:11px; color:var(--accent); font-weight:600; cursor:pointer; list-style:none;">
                                            <i class="fas fa-chevron-down" style="font-size:9px;"></i> +{{ $item->detail->count() - 2 }} barang lainnya
                                        </summary>
                                        <div style="margin-top:4px; padding-left:8px; border-left:2px solid var(--border); display:flex; flex-direction:column; gap:3px;">
                                            @foreach($item->detail->skip(2) as $d)
                                                <div style="font-size:11.5px; color:var(--text-primary); display:flex; align-items:center; gap:4px;">
                                                    <span style="color:var(--text-muted);">&bull;</span>
                                                    <span>{{ $d->barang->nama_barang ?? '-' }}</span>
                                                    <span style="color:var(--text-muted);">&mdash;</span>
                                                    <span style="font-weight:700; color:var(--success);">+{{ number_format($d->jumlah, 0, ',', '.') }} {{ $d->barang->satuan ?? 'unit' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                    Total: <strong style="color:var(--text-primary);">{{ number_format($item->detail->sum('jumlah'), 0, ',', '.') }}</strong> unit ({{ $item->detail->count() }} jenis)
                                </div>
                            </div>
                        @endif
                    </td>
                    <td style="text-align:right; font-weight:700; color:var(--success);">
                        Rp {{ number_format($item->total, 0, ',', '.') }}
                    </td>
                    <td style="font-size:12.5px; color:var(--text-muted);">
                        <i class="fas fa-user-circle" style="margin-right:4px;"></i> {{ $item->pengguna->nama ?? '-' }}
                    </td>
                    <td style="text-align:right;">
                        <div style="display:inline-flex; gap:6px;">
                            <a href="{{ route('barang-masuk.show', $item->id) }}" class="btn btn-secondary btn-sm" title="Lihat Detail Transaksi">
                                <i class="fas fa-eye"></i> Detail
                            </a>
                            @if(auth()->user()->isAdmin())
                                @if($item->returKeluar->isNotEmpty())
                                    <button type="button" class="btn btn-sm" style="background:rgba(245,158,11,0.15); color:var(--warning); border:1px solid rgba(245,158,11,0.3); cursor:pointer;" onclick="alert('Transaksi {{ $item->no_transaksi }} tidak dapat dihapus karena memiliki riwayat transaksi Retur Keluar: {{ $item->returKeluar->pluck('no_transaksi')->implode(', ') }}.\n\nSilakan batalkan/hapus transaksi retur keluar terkait terlebih dahulu.')" title="Terkait Retur Keluar: {{ $item->returKeluar->pluck('no_transaksi')->implode(', ') }}">
                                        <i class="fas fa-lock"></i>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('{{ route('barang-masuk.destroy', $item->id) }}', 'Apakah Anda yakin ingin membatalkan transaksi {{ $item->no_transaksi }}? Stok barang akan dikurangi kembali.')" title="Batalkan Transaksi">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:35px; color:var(--text-muted);">
                        <i class="fas fa-inbox" style="font-size:36px; display:block; margin-bottom:12px; opacity:0.4;"></i>
                        Belum ada transaksi barang masuk yang tercatat.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($barangMasukList->hasPages())
    <div class="pagination-bar">
        <div>Menampilkan {{ $barangMasukList->firstItem() }} - {{ $barangMasukList->lastItem() }} dari {{ $barangMasukList->total() }} data</div>
        <div>{{ $barangMasukList->links() }}</div>
    </div>
    @endif
</div>
@endsection
