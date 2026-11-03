@extends('layouts.app')

@section('title', 'Detail Produk — ' . $barang->nama_barang)
@section('page-title', 'Detail Produk')
@section('breadcrumb', 'SBS Warehouse / Master Data / Data Barang / Detail')

@section('content')
<div style="max-width:1100px; margin:0 auto;">
    <!-- Top Action Header -->
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; flex-wrap:wrap; gap:16px;">
        <div>
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:6px;">
                <span style="font-family:monospace; font-size:13px; font-weight:800; background:rgba(0,194,203,0.15); color:var(--accent); border:1px solid rgba(0,194,203,0.3); border-radius:6px; padding:3px 10px;">
                    {{ $barang->kode_barang }}
                </span>
                <span class="badge {{ $barang->is_active ? 'badge-success' : 'badge-danger' }}">
                    {{ $barang->is_active ? 'Produk Aktif' : 'Non-Aktif' }}
                </span>
            </div>
            <h2 style="font-size:24px; font-weight:800; letter-spacing:-0.4px; color:var(--text-primary); margin:0;">
                {{ $barang->nama_barang }}
            </h2>
            <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">
                Kategori: <strong style="color:var(--text-light)">{{ $barang->jenisBarang->nama_jenis ?? '-' }}</strong>
                @if($barang->kemasan)
                    &bull; Kemasan: <strong style="color:var(--text-light)">{{ $barang->kemasan }}</strong>
                @endif
                @if($barang->lokasi_rak)
                    &bull; Rak Gudang: <strong style="color:var(--text-light)">{{ $barang->lokasi_rak }}</strong>
                @endif
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:10px;">
            <a href="{{ route('barang.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('barang.edit', $barang->id) }}" class="btn btn-secondary">
                    <i class="fas fa-pen-to-square"></i> Edit Produk
                </a>
                <a href="{{ route('pengendalian-persediaan.index', ['barang_id' => $barang->id]) }}" class="btn btn-primary">
                    <i class="fas fa-chart-line"></i> Kelola ROP & Safety Stock
                </a>
            @endif
        </div>
    </div>

    <!-- Metric Stat Cards -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:18px; margin-bottom:28px;">
        <!-- Stok Saat Ini -->
        <div class="stat-card {{ in_array($barang->status_stok, ['habis', 'kritis']) ? 'stat-danger' : (in_array($barang->status_stok, ['menipis', 'warning']) ? 'stat-warning' : 'stat-success') }}">
            <div class="card-header">
                <div class="card-icon">
                    @if($barang->status_stok === 'habis')
                        <i class="fas fa-ban"></i>
                    @elseif($barang->status_stok === 'kritis')
                        <i class="fas fa-circle-exclamation"></i>
                    @elseif(in_array($barang->status_stok, ['menipis', 'warning']))
                        <i class="fas fa-triangle-exclamation"></i>
                    @else
                        <i class="fas fa-circle-check"></i>
                    @endif
                </div>
                <div class="card-label">Stok Fisik Saat Ini</div>
            </div>
            <div class="card-value" style="color:{{ in_array($barang->status_stok, ['habis', 'kritis']) ? '#f87171' : (in_array($barang->status_stok, ['menipis', 'warning']) ? '#fde68a' : '#86efac') }}">
                {{ number_format($barang->stok) }} <span style="font-size:14px; font-weight:600; color:var(--text-muted);">{{ $barang->satuan }}</span>
            </div>
            <div class="card-sub">
                Status: 
                @if($barang->status_stok === 'habis')
                    <strong style="color:#f87171;"><i class="fas fa-ban"></i> HABIS (= 0)</strong>
                @elseif($barang->status_stok === 'kritis')
                    <strong style="color:#f87171;"><i class="fas fa-circle-exclamation"></i> KRITIS (&le; Safety Stock)</strong>
                @elseif(in_array($barang->status_stok, ['menipis', 'warning']))
                    <strong style="color:#fde68a;"><i class="fas fa-triangle-exclamation"></i> MENIPIS (&le; ROP)</strong>
                @else
                    <strong style="color:#86efac;"><i class="fas fa-circle-check"></i> AMAN (&gt; ROP)</strong>
                @endif
            </div>
        </div>

        <!-- Safety Stock -->
        <div class="stat-card stat-primary">
            <div class="card-header">
                <div class="card-icon"><i class="fas fa-shield-halved"></i></div>
                <div class="card-label">Safety Stock (SS)</div>
            </div>
            <div class="card-value">
                @if($latestPengendalian)
                    {{ number_format($latestPengendalian->safety_stock) }} <span style="font-size:14px; font-weight:600; color:var(--text-muted);">{{ $barang->satuan }}</span>
                @else
                    <span style="font-size:18px; color:var(--text-muted)">Belum Dihitung</span>
                @endif
            </div>
            <div class="card-sub">
                @if($latestPengendalian)
                    Batas stok pengaman fisik
                @else
                    Gunakan Pengendalian Persediaan
                @endif
            </div>
        </div>

        <!-- Reorder Point (ROP) -->
        <div class="stat-card stat-accent">
            <div class="card-header">
                <div class="card-icon"><i class="fas fa-truck-ramp-box"></i></div>
                <div class="card-label">Reorder Point (ROP)</div>
            </div>
            <div class="card-value">
                @if($latestPengendalian)
                    {{ number_format($latestPengendalian->reorder_point) }} <span style="font-size:14px; font-weight:600; color:var(--text-muted);">{{ $barang->satuan }}</span>
                @else
                    <span style="font-size:18px; color:var(--text-muted)">Belum Dihitung</span>
                @endif
            </div>
            <div class="card-sub">
                @if($latestPengendalian)
                    Periode Target: {{ sprintf('%02d/%d', $latestPengendalian->bulan, $latestPengendalian->tahun) }}
                @else
                    Titik picu pemesanan ulang
                @endif
            </div>
        </div>

        <!-- Stok Minimum Manual (Referensi Internal) -->
        <div class="stat-card stat-info">
            <div class="card-header">
                <div class="card-icon"><i class="fas fa-circle-info"></i></div>
                <div class="card-label">Stok Min (Manual)</div>
            </div>
            <div class="card-value">
                {{ number_format($barang->stok_minimum) }} <span style="font-size:14px; font-weight:600; color:var(--text-muted);">{{ $barang->satuan }}</span>
            </div>
            <div class="card-sub">Referensi internal (opsional)</div>
        </div>
    </div>
            <div class="card-sub">
                Lead Time: {{ $barang->lead_time }} hari
            </div>
        </div>
    </div>

    <!-- Main Content Details Grid -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:28px;">
        <!-- Card 1: Informasi Spesifikasi & Finansial -->
        <div class="card">
            <div class="card-title-bar">
                <h3><i class="fas fa-circle-info" style="color:var(--accent); margin-right:8px;"></i> Informasi Produk</h3>
            </div>
            <div class="card-body">
                <table class="tbl" style="margin-bottom:0;">
                    <tbody>
                        <tr>
                            <td style="width:38%; color:var(--text-muted); font-weight:600;">Kode Produk</td>
                            <td><strong style="color:var(--accent);">{{ $barang->kode_barang }}</strong></td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Kategori / Jenis</td>
                            <td>{{ $barang->jenisBarang->nama_jenis ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Satuan Satuan</td>
                            <td>{{ $barang->satuan }}</td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Kemasan Produk</td>
                            <td>{{ $barang->kemasan ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Lokasi Rak</td>
                            <td><i class="fas fa-location-dot" style="color:var(--accent);"></i> {{ $barang->lokasi_rak ?: 'Belum ditentukan' }}</td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Supplier Utama</td>
                            <td>{{ $barang->supplierUtama->first()?->nama_supplier ?? 'Belum terhubung' }}</td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Harga Beli</td>
                            <td>Rp {{ number_format($barang->harga_beli, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Harga Jual</td>
                            <td>Rp {{ number_format($barang->harga_jual, 0, ',', '.') }}</td>
                        </tr>
                        @if($barang->deskripsi)
                        <tr>
                            <td style="color:var(--text-muted); font-weight:600;">Deskripsi</td>
                            <td style="color:var(--text-light); line-height:1.5;">{{ $barang->deskripsi }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Card 2: Pengendalian Persediaan & ROP Terkini -->
        <div class="card">
            <div class="card-title-bar">
                <h3><i class="fas fa-calculator" style="color:var(--primary-light); margin-right:8px;"></i> Parameter Pengendalian Persediaan</h3>
                <a href="{{ route('pengendalian-persediaan.index', ['barang_id' => $barang->id]) }}" class="see-all">
                    Buka Kalkulator <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="card-body">
                @if($latestPengendalian)
                    <table class="tbl" style="margin-bottom:16px;">
                        <tbody>
                            <tr>
                                <td style="width:42%; color:var(--text-muted); font-weight:600;">Periode Target</td>
                                <td><strong>Bulan {{ sprintf('%02d / %d', $latestPengendalian->bulan, $latestPengendalian->tahun) }}</strong></td>
                            </tr>
                            <tr>
                                <td style="color:var(--text-muted); font-weight:600;">Permintaan Harian (d)</td>
                                <td>{{ number_format($latestPengendalian->permintaan_harian, 5) }} {{ $barang->satuan }}/hari</td>
                            </tr>
                            <tr>
                                <td style="color:var(--text-muted); font-weight:600;">Standar Deviasi (&sigma;d)</td>
                                <td>{{ number_format($latestPengendalian->standar_deviasi, 4) }}</td>
                            </tr>
                            <tr>
                                <td style="color:var(--text-muted); font-weight:600;">Service Level (Z)</td>
                                <td>{{ $latestPengendalian->service_level }}% (Z = {{ $latestPengendalian->z_score }})</td>
                            </tr>
                            <tr>
                                <td style="color:var(--text-muted); font-weight:600;">Lead Time Pengadaan</td>
                                <td>{{ $latestPengendalian->lead_time }} hari</td>
                            </tr>
                            <tr>
                                <td style="color:var(--text-muted); font-weight:600;">Keterangan ROP</td>
                                <td style="font-size:12px; color:var(--text-muted);">{{ $latestPengendalian->keterangan ?: '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                @else
                    <div style="padding:32px 16px; text-align:center; color:var(--text-muted);">
                        <i class="fas fa-calculator" style="font-size:32px; margin-bottom:10px; opacity:0.4;"></i>
                        <div style="font-weight:700; color:var(--text-primary); margin-bottom:4px;">Belum Ada Parameter ROP</div>
                        <p style="font-size:12.5px; max-width:320px; margin:0 auto 16px;">
                            Produk ini belum dihitung titik pemesanannya. Jalankan peramalan SES dan kalkulasi ROP sekarang.
                        </p>
                        <a href="{{ route('pengendalian-persediaan.index', ['barang_id' => $barang->id]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-calculator"></i> Hitung ROP Sekarang
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Riwayat Notifikasi Terkait Produk Ini -->
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-bell" style="color:var(--warning); margin-right:8px;"></i> Riwayat Notifikasi Terkini Produk Ini</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:140px;">Tipe Status</th>
                            <th>Judul & Ringkasan Pesan</th>
                            <th style="width:120px;">Stok Terpantau</th>
                            <th style="width:120px;">Batas ROP</th>
                            <th style="width:130px;">Status</th>
                            <th style="width:150px;">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($barang->notifikasi as $notif)
                            <tr>
                                <td>
                                    @if($notif->tipe === 'stok_kritis')
                                        <span class="badge badge-danger"><i class="fas fa-triangle-exclamation"></i> Kritis</span>
                                    @elseif($notif->tipe === 'stok_warning')
                                        <span class="badge badge-warning"><i class="fas fa-bell"></i> Menipis</span>
                                    @else
                                        <span class="badge badge-success"><i class="fas fa-check"></i> Pulih Aman</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:700; color:var(--text-primary); margin-bottom:2px;">{{ $notif->judul }}</div>
                                    <div style="font-size:12px; color:var(--text-muted); line-height:1.4;">{{ $notif->pesan }}</div>
                                </td>
                                <td>
                                    <span style="font-weight:700; color:var(--text-primary);">{{ number_format($notif->stok_saat_ini) }}</span> {{ $barang->satuan }}
                                </td>
                                <td style="color:var(--text-muted);">
                                    {{ number_format($notif->rop_saat_ini) }} {{ $barang->satuan }}
                                </td>
                                <td>
                                    @if($notif->is_read)
                                        <span class="badge badge-success"><i class="fas fa-check-double"></i> Telah Dibaca</span>
                                    @else
                                        <span class="badge badge-warning"><i class="fas fa-clock"></i> Belum Dibaca</span>
                                    @endif
                                </td>
                                <td style="font-size:12px; color:var(--text-muted);">
                                    {{ $notif->created_at->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center; padding:24px; color:var(--text-muted);">
                                    Belum pernah tercatat notifikasi stok kritis atau peringatan untuk produk ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
