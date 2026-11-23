@extends('layouts.app')

@section('title', 'Laporan Stok')
@section('page-title', 'Laporan Rekapitulasi Stok')
@section('breadcrumb', 'SBS Warehouse / Laporan / Laporan Stok')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Rekapitulasi Persediaan Inventaris Gudang</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Laporan posisi stok fisik, stok minimum, nilai aset inventaris, dan status ketersediaan</p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank" class="btn btn-secondary">
            <i class="fas fa-print"></i> Cetak Laporan (PDF / Print)
        </a>
    </div>
</div>

<!-- STAT SUMMARY -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom:20px;">
    <div class="stat-card stat-primary">
        <div class="card-header">
            <span class="card-label">Total Varian Produk</span>
            <div class="card-icon"><i class="fas fa-boxes-stacked"></i></div>
        </div>
        <div class="card-value">{{ $barangList->count() }}</div>
        <div class="card-sub">SKU komoditas aktif</div>
    </div>

    <div class="stat-card stat-info">
        <div class="card-header">
            <span class="card-label">Total Unit Fisik</span>
            <div class="card-icon"><i class="fas fa-cubes"></i></div>
        </div>
        <div class="card-value">{{ number_format($totalStokFisik) }}</div>
        <div class="card-sub">Unit botol / jeriken di gudang</div>
    </div>

    <div class="stat-card stat-success">
        <div class="card-header">
            <span class="card-label">Valuasi Nilai Persediaan</span>
            <div class="card-icon"><i class="fas fa-wallet"></i></div>
        </div>
        <div class="card-value" style="font-size:22px; color:#86efac;">Rp {{ number_format($totalNilaiAset, 0, ',', '.') }}</div>
        <div class="card-sub">Berdasarkan HPP (harga beli)</div>
    </div>
</div>

<!-- FILTER -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('laporan.stok') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="min-width:200px;">
                <select name="jenis_id" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Semua Kategori Jenis --</option>
                    @foreach($jenisList as $j)
                        <option value="{{ $j->id }}" {{ request('jenis_id') == $j->id ? 'selected' : '' }}>
                            {{ $j->nama_jenis }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="min-width:210px;">
                <select name="status" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Semua Status Stok (SS & ROP) --</option>
                    <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>Stok Habis (0 Unit)</option>
                    <option value="kritis" {{ request('status') == 'kritis' ? 'selected' : '' }}>Stok Kritis (&le; SS)</option>
                    <option value="menipis" {{ in_array(request('status'), ['menipis', 'warning']) ? 'selected' : '' }}>Stok Menipis (&le; ROP)</option>
                    <option value="aman" {{ request('status') == 'aman' ? 'selected' : '' }}>Stok Aman (&gt; ROP)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-filter"></i> Filter
            </button>
            @if(request('jenis_id') || request('status'))
                <a href="{{ route('laporan.stok') }}" class="btn btn-secondary" title="Reset">
                    <i class="fas fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>
</div>

<!-- REKAPITULASI BERDASARKAN JENIS BARANG -->
@if(isset($rekapJenis) && $rekapJenis->count() > 0)
<div class="card" style="margin-bottom:20px;">
    <div class="card-title-bar">
        <h3><i class="fas fa-layer-group" style="color:var(--primary-light); margin-right:8px;"></i> Rekapitulasi Stok Berdasarkan Jenis Barang</h3>
        <span style="font-size:12px; color:var(--text-muted);">Akumulasi stok dan valuasi per kategori produk</span>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Jenis Barang</th>
                    <th style="text-align:center;">Jumlah Produk</th>
                    <th style="text-align:right;">Total Stok per Satuan</th>
                    <th style="text-align:right;">Valuasi Nilai Aset</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapJenis as $idx => $r)
                <tr>
                    <td style="color:var(--text-muted);">{{ $idx + 1 }}</td>
                    <td style="font-weight:700;"><span class="badge badge-primary">{{ $r['nama_jenis'] }}</span></td>
                    <td style="text-align:center; font-weight:600;">{{ $r['jumlah_item'] }} SKU</td>
                    <td style="text-align:right; font-weight:700; color:var(--text-primary);">{{ $r['rincian_satuan'] }}</td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">Rp {{ number_format($r['total_nilai'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--bg-card); font-weight:bold;">
                    <td colspan="2" style="text-align:right;">TOTAL KESELURUHAN:</td>
                    <td style="text-align:center;">{{ $barangList->count() }} SKU</td>
                    <td style="text-align:right;">{{ number_format($totalStokFisik) }} Unit Fisik</td>
                    <td style="text-align:right; color:#86efac;">Rp {{ number_format($totalNilaiAset, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

<!-- TABEL REKAP -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-file-chart-column" style="color:var(--primary-light); margin-right:8px;"></i> Rekapitulasi Posisi Stok Barang</h3>
        <span style="font-size:12px; color:var(--text-muted);">Dicetak otomatis sistem: {{ now()->isoFormat('D MMMM Y, HH:mm') }} WIB</span>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Rak</th>
                    <th style="text-align:right;">Stok Fisik</th>
                    <th style="text-align:right;">Safety Stock</th>
                    <th style="text-align:right;">ROP</th>
                    <th style="text-align:right;" title="Stok Minimum Manual (Referensi Internal)">Min (Ref)</th>
                    <th style="text-align:right;">Harga Beli</th>
                    <th style="text-align:right;">Valuasi Aset (Rp)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($barangList as $index => $b)
                @php $p = $b->latest_pengendalian; @endphp
                <tr>
                    <td style="color:var(--text-muted);">{{ $index + 1 }}</td>
                    <td style="font-family:monospace; font-weight:700; color:var(--accent);">{{ $b->kode_barang }}</td>
                    <td style="font-weight:600;">{{ $b->nama_barang }}</td>
                    <td><span class="badge badge-primary">{{ $b->jenisBarang->nama_jenis ?? '-' }}</span></td>
                    <td>{{ $b->lokasi_rak ?: '-' }}</td>
                    <td style="text-align:right; font-weight:700; font-size:14px; color:{{ in_array($b->status_stok, ['habis', 'kritis']) ? 'var(--danger)' : (in_array($b->status_stok, ['menipis', 'warning']) ? 'var(--warning)' : 'var(--text-primary)') }};">
                        {{ number_format($b->stok) }} <span style="font-size:11px; color:var(--text-muted);">{{ $b->satuan }}</span>
                    </td>
                    <td style="text-align:right; font-weight:600; color:var(--primary-light);">
                        {{ $p ? number_format($p->safety_stock) : '-' }}
                    </td>
                    <td style="text-align:right; font-weight:600; color:var(--accent);">
                        {{ $p ? number_format($p->reorder_point) : '-' }}
                    </td>
                    <td style="text-align:right; color:var(--text-muted); font-size:12px;">{{ number_format($b->stok_minimum) }}</td>
                    <td style="text-align:right;">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">
                        Rp {{ number_format($b->stok * $b->harga_beli, 0, ',', '.') }}
                    </td>
                    <td>
                        @if($b->status_stok === 'habis')
                            <span class="badge badge-danger" style="background:rgba(239,68,68,0.25); color:#f87171;"><i class="fas fa-ban"></i> Habis</span>
                        @elseif($b->status_stok === 'kritis')
                            <span class="badge badge-danger"><i class="fas fa-circle-exclamation"></i> Kritis</span>
                        @elseif(in_array($b->status_stok, ['menipis', 'warning']))
                            <span class="badge badge-warning"><i class="fas fa-triangle-exclamation"></i> Menipis</span>
                        @else
                            <span class="badge badge-success"><i class="fas fa-check"></i> Aman</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" style="text-align:center; padding:35px; color:var(--text-muted);">
                        Tidak ada data stok yang sesuai filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:rgba(255,255,255,0.02); font-weight:700;">
                    <td colspan="5" style="text-align:right; padding:16px;">TOTAL KESELURUHAN:</td>
                    <td style="text-align:right; padding:16px; font-size:15px; color:var(--text-primary);">{{ number_format($totalStokFisik) }}</td>
                    <td colspan="4"></td>
                    <td style="text-align:right; padding:16px; font-size:16px; color:#86efac; font-family:monospace;">
                        Rp {{ number_format($totalNilaiAset, 0, ',', '.') }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
