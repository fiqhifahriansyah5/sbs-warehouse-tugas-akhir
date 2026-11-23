@extends('layouts.app')

@section('title', 'Laporan Barang Keluar')
@section('page-title', 'Laporan Barang Keluar')
@section('breadcrumb', 'SBS Warehouse / Laporan / Barang Keluar')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Laporan Transaksi Distribusi & Penjualan Barang</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Rekapitulasi pengeluaran stok inventaris ke pelanggan dan distributor</p>
    </div>
    <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank" class="btn btn-secondary">
        <i class="fas fa-print"></i> Cetak Laporan (PDF / Print)
    </a>
</div>

<!-- STAT SUMMARY -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom:20px;">
    <div class="stat-card stat-warning">
        <div class="card-header">
            <span class="card-label">Total Transaksi</span>
            <div class="card-icon"><i class="fas fa-dolly"></i></div>
        </div>
        <div class="card-value">{{ $totalTransaksi }}</div>
        <div class="card-sub">Surat jalan pengeluaran</div>
    </div>

    <div class="stat-card stat-info">
        <div class="card-header">
            <span class="card-label">Total Unit Keluar</span>
            <div class="card-icon"><i class="fas fa-box-open"></i></div>
        </div>
        <div class="card-value">{{ number_format($totalKuantitas) }}</div>
        <div class="card-sub">Unit komoditas terdistribusi</div>
    </div>

    <div class="stat-card stat-accent">
        <div class="card-header">
            <span class="card-label">Total Omzet Penjualan</span>
            <div class="card-icon"><i class="fas fa-chart-line"></i></div>
        </div>
        <div class="card-value" style="font-size:22px; color:#93c5fd;">Rp {{ number_format($totalNominal, 0, ',', '.') }}</div>
        <div class="card-sub">Periode terpilih</div>
    </div>
</div>

<!-- FILTER PERIODE & PENCARIAN -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('laporan.barang-keluar') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Periode Dari:</span>
                <input type="date" name="tanggal_dari" value="{{ $startDate }}" class="form-control" style="width:160px;">
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Sampai:</span>
                <input type="date" name="tanggal_sampai" value="{{ $endDate }}" class="form-control" style="width:160px;">
            </div>
            <div style="flex:1; min-width:200px; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari tujuan pembeli..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-filter"></i> Terapkan Filter
            </button>
        </form>
    </div>
</div>

<!-- REKAPITULASI BERDASARKAN JENIS BARANG -->
@if(isset($rekapJenis) && $rekapJenis->count() > 0)
<div class="card" style="margin-bottom:20px;">
    <div class="card-title-bar">
        <h3><i class="fas fa-layer-group" style="color:var(--warning); margin-right:8px;"></i> Rekapitulasi Barang Keluar Berdasarkan Jenis Barang</h3>
        <span style="font-size:12px; color:var(--text-muted);">Akumulasi kuantitas keluar per kategori produk (Periode Aktif)</span>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Jenis Barang</th>
                    <th style="text-align:center;">Jumlah Transaksi</th>
                    <th style="text-align:right;">Total Kuantitas Keluar per Satuan</th>
                    <th style="text-align:right;">Total Nilai (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapJenis as $idx => $r)
                <tr>
                    <td style="color:var(--text-muted);">{{ $idx + 1 }}</td>
                    <td style="font-weight:700;"><span class="badge badge-primary">{{ $r['nama_jenis'] }}</span></td>
                    <td style="text-align:center; font-weight:600;">{{ $r['jumlah_transaksi'] }} Transaksi</td>
                    <td style="text-align:right; font-weight:700; color:var(--text-primary);">{{ $r['rincian_satuan'] }}</td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">Rp {{ number_format($r['total_nominal'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--bg-card); font-weight:bold;">
                    <td colspan="2" style="text-align:right;">TOTAL DISTRIBUSI:</td>
                    <td style="text-align:center;">{{ $totalTransaksi }} Transaksi</td>
                    <td style="text-align:right;">{{ number_format($totalKuantitas) }} Total Unit</td>
                    <td style="text-align:right; color:#86efac;">Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

<!-- TABEL REKAP BARANG KELUAR -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-file-export" style="color:var(--warning); margin-right:8px;"></i> Daftar Pengeluaran ({{ date('d M Y', strtotime($startDate)) }} &mdash; {{ date('d M Y', strtotime($endDate)) }})</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Tujuan Pembeli / Ekspedisi</th>
                    <th>No. Surat Jalan</th>
                    <th>Rincian Item</th>
                    <th style="text-align:right;">Total Nilai</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksiList as $index => $t)
                <tr>
                    <td style="color:var(--text-muted);">{{ $index + 1 }}</td>
                    <td style="font-family:monospace; font-weight:700; color:var(--accent);">
                        <a href="{{ route('barang-keluar.show', $t->id) }}" style="color:inherit; text-decoration:none;">
                            {{ $t->no_transaksi }}
                        </a>
                    </td>
                    <td>{{ $t->tanggal_keluar->format('d/m/Y') }}</td>
                    <td style="font-weight:600;">{{ $t->tujuan }}</td>
                    <td>{{ $t->no_surat_jalan ?: '-' }}</td>
                    <td style="font-size:12.5px;">
                        @foreach($t->detail as $d)
                            <div>&bull; {{ $d->barang->nama_barang ?? '-' }} ({{ $d->jumlah }} {{ $d->barang->satuan ?? '' }})</div>
                        @endforeach
                    </td>
                    <td style="text-align:right; font-weight:700; color:#93c5fd;">
                        Rp {{ number_format($t->total, 0, ',', '.') }}
                    </td>
                    <td style="font-size:12.5px; color:var(--text-muted);">{{ $t->pengguna->nama ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:35px; color:var(--text-muted);">
                        Tidak ada transaksi barang keluar pada rentang tanggal tersebut.
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:rgba(255,255,255,0.02); font-weight:700;">
                    <td colspan="6" style="text-align:right; padding:16px;">TOTAL KESELURUHAN PERIODE:</td>
                    <td style="text-align:right; padding:16px; font-size:16px; color:#93c5fd; font-family:monospace;">
                        Rp {{ number_format($totalNominal, 0, ',', '.') }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
