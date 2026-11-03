@extends('layouts.app')

@section('title', 'Detail Adjustment #' . $adjustment->no_transaksi)
@section('page-title', 'Detail Adjustment')
@section('breadcrumb', 'SBS Warehouse / Adjustment / Detail')

@section('content')
<div style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h2 style="font-size:20px; font-weight:800;">Detail Adjustment Stok</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">No. Transaksi: <strong style="color:var(--accent);">{{ $adjustment->no_transaksi }}</strong></p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="{{ route('adjustment.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-title-bar"><h3><i class="fas fa-info-circle" style="color:var(--warning); margin-right:8px;"></i> Informasi Adjustment</h3></div>
        <div class="card-body" style="padding:24px;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">No. Transaksi</div>
                    <div style="font-family:monospace; font-weight:700; font-size:15px; color:var(--accent);">{{ $adjustment->no_transaksi }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Tanggal</div>
                    <div style="font-weight:600;">{{ $adjustment->tanggal_adjustment->format('d F Y') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Jenis Adjustment</div>
                    <div style="margin-top:4px;">
                        @if($adjustment->jenis === 'penambahan')
                            <span class="badge badge-success"><i class="fas fa-plus"></i> Penambahan Stok</span>
                        @else
                            <span class="badge badge-danger"><i class="fas fa-minus"></i> Pengurangan Stok</span>
                        @endif
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Petugas</div>
                    <div style="font-weight:600;">{{ $adjustment->pengguna->nama ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Alasan</div>
                    <div>{{ $adjustment->alasan ?: '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Keterangan</div>
                    <div>{{ $adjustment->keterangan ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title-bar"><h3><i class="fas fa-list" style="color:var(--accent); margin-right:8px;"></i> Rincian Barang</h3></div>
        <div class="table-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Jenis</th>
                        <th style="text-align:center;">Stok Sebelum</th>
                        <th style="text-align:center;">Jumlah Adjust</th>
                        <th style="text-align:center;">Stok Sesudah</th>
                        <th style="text-align:right;">Harga Satuan</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($adjustment->detail as $i => $d)
                    <tr>
                        <td style="color:var(--text-muted);">{{ $i + 1 }}</td>
                        <td style="font-weight:600;">{{ $d->barang->nama_barang ?? '-' }}</td>
                        <td style="font-size:12px; color:var(--text-muted);">{{ $d->barang->jenisBarang->nama_jenis ?? '-' }}</td>
                        <td style="text-align:center;">{{ number_format($d->stok_sebelum) }}</td>
                        <td style="text-align:center; font-weight:700;">
                            @if($adjustment->jenis === 'penambahan')
                                <span style="color:#86efac;">+{{ number_format($d->jumlah) }}</span>
                            @else
                                <span style="color:#fca5a5;">-{{ number_format($d->jumlah) }}</span>
                            @endif
                        </td>
                        <td style="text-align:center; font-weight:700;">{{ number_format($d->stok_sesudah) }}</td>
                        <td style="text-align:right;">Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                        <td style="text-align:right; font-weight:700; color:#86efac;">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="font-weight:700; background:rgba(255,255,255,0.02);">
                        <td colspan="7" style="text-align:right; padding:14px;">Total Nilai Adjustment:</td>
                        <td style="text-align:right; padding:14px; color:#86efac; font-family:monospace; font-size:15px;">
                            Rp {{ number_format($adjustment->total, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
