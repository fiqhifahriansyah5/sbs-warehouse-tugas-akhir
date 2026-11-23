@extends('layouts.app')

@section('title', 'Laporan Retur Masuk')
@section('page-title', 'Laporan Retur Masuk')
@section('breadcrumb', 'SBS Warehouse / Laporan / Retur Masuk')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Laporan Retur Masuk</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Rekapitulasi pengembalian barang dari pelanggan / penerima distribusi</p>
    </div>
    <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank" class="btn btn-secondary">
        <i class="fas fa-print"></i> Cetak Laporan (PDF / Print)
    </a>
</div>

<!-- STAT SUMMARY -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom:20px;">
    <div class="stat-card stat-success">
        <div class="card-header">
            <span class="card-label">Total Transaksi Retur</span>
            <div class="card-icon"><i class="fas fa-rotate-right"></i></div>
        </div>
        <div class="card-value">{{ $totalTransaksi }}</div>
        <div class="card-sub">Penerimaan retur pelanggan</div>
    </div>
    <div class="stat-card stat-info">
        <div class="card-header">
            <span class="card-label">Total Unit Diterima</span>
            <div class="card-icon"><i class="fas fa-boxes-packing"></i></div>
        </div>
        <div class="card-value">{{ number_format($totalKuantitas) }}</div>
        <div class="card-sub">
            <span style="color:#86efac;">{{ number_format($totalLayak) }} Layak</span> &bull; 
            <span style="color:#fca5a5;">{{ number_format($totalRusak) }} Rusak</span>
        </div>
    </div>
    <div class="stat-card stat-primary">
        <div class="card-header">
            <span class="card-label">Total Nilai Retur</span>
            <div class="card-icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
        <div class="card-value" style="font-size:22px; color:#86efac;">Rp {{ number_format($totalNominal, 0, ',', '.') }}</div>
        <div class="card-sub">Periode terpilih</div>
    </div>
</div>

<!-- FILTER -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" action="{{ route('laporan.retur-masuk') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <div style="flex:1; min-width:200px; position:relative;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pelanggan / no. transaksi..." class="form-control" style="padding-left:36px;">
                <i class="fas fa-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Dari:</span>
                <input type="date" name="tanggal_dari" value="{{ $startDate }}" class="form-control" style="width:150px;">
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:12px; color:var(--text-muted);">Sampai:</span>
                <input type="date" name="tanggal_sampai" value="{{ $endDate }}" class="form-control" style="width:150px;">
            </div>
            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Terapkan Filter</button>
            <a href="{{ route('laporan.retur-masuk') }}" class="btn btn-secondary"><i class="fas fa-refresh"></i></a>
        </form>
    </div>
</div>

<!-- REKAPITULASI BERDASARKAN JENIS BARANG -->
@if(isset($rekapJenis) && $rekapJenis->count() > 0)
<div class="card" style="margin-bottom:20px;">
    <div class="card-title-bar">
        <h3><i class="fas fa-layer-group" style="color:#86efac; margin-right:8px;"></i> Rekapitulasi Retur Masuk Berdasarkan Jenis Barang</h3>
        <span style="font-size:12px; color:var(--text-muted);">Pemisahan kondisi layak & rusak per kategori produk (Periode Aktif)</span>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Jenis Barang</th>
                    <th style="text-align:center;">Jumlah Transaksi</th>
                    <th style="text-align:right;">Kondisi Layak (per Satuan)</th>
                    <th style="text-align:right;">Kondisi Rusak (per Satuan)</th>
                    <th style="text-align:right;">Total Retur (per Satuan)</th>
                    <th style="text-align:right;">Total Nilai (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapJenis as $idx => $r)
                <tr>
                    <td style="color:var(--text-muted);">{{ $idx + 1 }}</td>
                    <td style="font-weight:700;"><span class="badge badge-primary">{{ $r['nama_jenis'] }}</span></td>
                    <td style="text-align:center; font-weight:600;">{{ $r['jumlah_transaksi'] }} Transaksi</td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">{{ $r['rincian_layak'] }}</td>
                    <td style="text-align:right; font-weight:700; color:#f87171;">{{ $r['rincian_rusak'] }}</td>
                    <td style="text-align:right; font-weight:700; color:var(--text-primary);">{{ $r['rincian_total'] }}</td>
                    <td style="text-align:right; font-weight:700; color:#86efac;">Rp {{ number_format($r['total_nominal'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--bg-card); font-weight:bold;">
                    <td colspan="2" style="text-align:right;">TOTAL RETUR MASUK:</td>
                    <td style="text-align:center;">{{ $totalTransaksi }} Transaksi</td>
                    <td style="text-align:right; color:#86efac;">{{ number_format($totalLayak) }} Unit Layak</td>
                    <td style="text-align:right; color:#f87171;">{{ number_format($totalRusak) }} Unit Rusak</td>
                    <td style="text-align:right;">{{ number_format($totalKuantitas) }} Total Unit</td>
                    <td style="text-align:right; color:#86efac;">Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

<!-- TABEL -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-file-circle-plus" style="color:#86efac; margin-right:8px;"></i> Rekapitulasi Retur Masuk ({{ date('d M Y', strtotime($startDate)) }} &mdash; {{ date('d M Y', strtotime($endDate)) }})</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Pengeluaran Asal</th>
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
                        <a href="{{ route('retur-masuk.show', $t->id) }}" style="color:inherit; text-decoration:none;">{{ $t->no_transaksi }}</a>
                    </td>
                    <td>{{ $t->tanggal_retur->format('d/m/Y') }}</td>
                    <td style="font-weight:600;">{{ $t->pelanggan ?: ($t->supplier->nama_supplier ?? '-') }}</td>
                    <td>
                        @if($t->barangKeluar)
                            <span class="badge" style="background:rgba(59,130,246,0.15); color:#93c5fd; padding:3px 7px; border-radius:6px;">
                                {{ $t->barangKeluar->no_transaksi }}
                            </span>
                        @else
                            <span style="color:var(--text-muted); font-size:12px;">Input Langsung</span>
                        @endif
                    </td>
                    <td style="font-size:12.5px;">{{ $t->alasan ?: '-' }}</td>
                    <td style="font-size:12px;">
                        @foreach($t->detail as $d)
                            <div style="margin-bottom:2px;">
                                &bull; {{ $d->barang->nama_barang ?? '-' }}: <strong>{{ $d->jumlah }} {{ $d->barang->satuan ?? 'unit' }}</strong>
                                <span class="badge" style="background:{{ $d->kondisi === 'layak' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' }}; color:{{ $d->kondisi === 'layak' ? '#86efac' : '#fca5a5' }}; font-size:10px; padding:1px 5px;">
                                    {{ $d->kondisi === 'layak' ? 'Layak' : 'Rusak' }}
                                </span>
                            </div>
                        @endforeach
                    </td>
                    <td style="text-align:right; font-weight:700; color:#86efac; font-family:monospace;">
                        Rp {{ number_format($t->total, 0, ',', '.') }}
                    </td>
                    <td style="font-size:12px;">{{ $t->pengguna->nama ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding:35px; color:var(--text-muted);">
                        Tidak ada transaksi retur masuk pada periode ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
