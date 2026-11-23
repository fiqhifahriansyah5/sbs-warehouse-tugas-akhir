@extends('layouts.app')

@section('title', 'Laporan Adjustment Stok')
@section('page-title', 'Laporan Adjustment Stok')
@section('breadcrumb', 'SBS Warehouse / Laporan / Adjustment')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Laporan Adjustment Stok</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Rekapitulasi penyesuaian stok barang berdasarkan rentang periode</p>
    </div>
    <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank" class="btn btn-secondary">
        <i class="fas fa-print"></i> Cetak Laporan (PDF / Print)
    </a>
</div>

<!-- STAT SUMMARY -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom:20px;">
    <div class="stat-card stat-primary">
        <div class="card-header">
            <span class="card-label">Total Transaksi</span>
            <div class="card-icon"><i class="fas fa-file-circle-check"></i></div>
        </div>
        <div class="card-value">{{ $totalTransaksi }}</div>
        <div class="card-sub">Adjustment dilakukan</div>
    </div>
    <div class="stat-card stat-success">
        <div class="card-header">
            <span class="card-label">Penambahan Stok</span>
            <div class="card-icon"><i class="fas fa-circle-plus"></i></div>
        </div>
        <div class="card-value">{{ $totalPenambahan }}</div>
        <div class="card-sub">Kali penambahan</div>
    </div>
    <div class="stat-card stat-danger" style="--stat-color: var(--danger);">
        <div class="card-header">
            <span class="card-label">Pengurangan Stok</span>
            <div class="card-icon"><i class="fas fa-circle-minus"></i></div>
        </div>
        <div class="card-value" style="color:#fca5a5;">{{ $totalPengurangan }}</div>
        <div class="card-sub">Kali pengurangan</div>
    </div>
    <div class="stat-card stat-info">
        <div class="card-header">
            <span class="card-label">Total Unit Adjustment</span>
            <div class="card-icon"><i class="fas fa-boxes-packing"></i></div>
        </div>
        <div class="card-value">{{ number_format($totalKuantitas) }}</div>
        <div class="card-sub">Unit disesuaikan</div>
    </div>
</div>

<!-- FILTER -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('laporan.adjustment') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Periode Dari:</span>
                <input type="date" name="tanggal_dari" value="{{ $startDate }}" class="form-control" style="width:160px;">
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Sampai:</span>
                <input type="date" name="tanggal_sampai" value="{{ $endDate }}" class="form-control" style="width:160px;">
            </div>
            <select name="jenis" class="form-control" style="width:180px;" onchange="this.form.submit()">
                <option value="">-- Semua Jenis --</option>
                <option value="penambahan" {{ request('jenis') === 'penambahan' ? 'selected' : '' }}>Penambahan</option>
                <option value="pengurangan" {{ request('jenis') === 'pengurangan' ? 'selected' : '' }}>Pengurangan</option>
            </select>
            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Terapkan Filter</button>
        </form>
    </div>
</div>

<!-- REKAPITULASI BERDASARKAN JENIS BARANG -->
@if(isset($rekapJenis) && $rekapJenis->count() > 0)
<div class="card" style="margin-bottom:20px;">
    <div class="card-title-bar">
        <h3><i class="fas fa-layer-group" style="color:var(--warning); margin-right:8px;"></i> Rekapitulasi Adjustment Berdasarkan Jenis Barang</h3>
        <span style="font-size:12px; color:var(--text-muted);">Pemisahan penambahan dan pengurangan stok per kategori produk (Periode Aktif)</span>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Jenis Barang</th>
                    <th style="text-align:center;">Jumlah Transaksi</th>
                    <th style="text-align:right;">Penambahan Stok (per Satuan)</th>
                    <th style="text-align:right;">Pengurangan Stok (per Satuan)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapJenis as $idx => $r)
                <tr>
                    <td style="color:var(--text-muted);">{{ $idx + 1 }}</td>
                    <td style="font-weight:700;"><span class="badge badge-primary">{{ $r['nama_jenis'] }}</span></td>
                    <td style="text-align:center; font-weight:600;">{{ $r['jumlah_transaksi'] }} Transaksi</td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">{{ $r['rincian_penambahan'] }}</td>
                    <td style="text-align:right; font-weight:700; color:#f87171;">{{ $r['rincian_pengurangan'] }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--bg-card); font-weight:bold;">
                    <td colspan="2" style="text-align:right;">TOTAL TRANSAKSI:</td>
                    <td style="text-align:center;">{{ $totalTransaksi }} Transaksi</td>
                    <td style="text-align:right; color:#86efac;">{{ $totalPenambahan }} Trx Penambahan</td>
                    <td style="text-align:right; color:#f87171;">{{ $totalPengurangan }} Trx Pengurangan</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

<!-- TABEL -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-file-circle-check" style="color:var(--warning); margin-right:8px;"></i> Daftar Adjustment ({{ date('d M Y', strtotime($startDate)) }} &mdash; {{ date('d M Y', strtotime($endDate)) }})</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Alasan</th>
                    <th>Rincian Barang</th>
                    <th style="text-align:right;">Total Nilai</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksiList as $index => $t)
                <tr>
                    <td style="color:var(--text-muted);">{{ $index + 1 }}</td>
                    <td style="font-family:monospace; font-weight:700; color:var(--accent);">
                        <a href="{{ route('adjustment.show', $t->id) }}" style="color:inherit; text-decoration:none;">{{ $t->no_transaksi }}</a>
                    </td>
                    <td>{{ $t->tanggal_adjustment->format('d/m/Y') }}</td>
                    <td>
                        @if($t->jenis === 'penambahan')
                            <span class="badge badge-success"><i class="fas fa-plus"></i> Penambahan</span>
                        @else
                            <span class="badge badge-danger"><i class="fas fa-minus"></i> Pengurangan</span>
                        @endif
                    </td>
                    <td style="font-size:12.5px;">{{ $t->alasan ?: '-' }}</td>
                    <td style="font-size:12.5px;">
                        @foreach($t->detail as $d)
                            <div>&bull; {{ $d->barang->nama_barang ?? '-' }} ({{ $t->jenis === 'penambahan' ? '+' : '-' }}{{ $d->jumlah }} {{ $d->barang->satuan ?? 'unit' }})</div>
                        @endforeach
                    </td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                    <td style="font-size:12.5px; color:var(--text-muted);">{{ $t->pengguna->nama ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:35px; color:var(--text-muted);">Tidak ada data adjustment pada rentang tanggal tersebut.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
