@extends('layouts.app')

@section('title', 'Detail Retur Keluar #' . $returKeluar->no_transaksi)
@section('page-title', 'Detail Retur Keluar')
@section('breadcrumb', 'SBS Warehouse / Retur Keluar / Detail')

@section('content')
<div style="max-width:960px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h2 style="font-size:20px; font-weight:800;">Detail Retur Keluar (ke Supplier)</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">No. Transaksi: <strong style="color:var(--accent);">{{ $returKeluar->no_transaksi }}</strong></p>
        </div>
        <a href="{{ route('retur-keluar.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-title-bar">
            <h3><i class="fas fa-circle-info" style="color:#f87171; margin-right:8px;"></i> Informasi Retur Keluar</h3>
        </div>
        <div class="card-body" style="padding:24px;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">No. Transaksi Retur</div>
                    <div style="font-family:monospace; font-weight:700; font-size:15px; color:var(--accent);">{{ $returKeluar->no_transaksi }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Tanggal Retur</div>
                    <div style="font-weight:600;">{{ $returKeluar->tanggal_retur->format('d F Y') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Supplier Tujuan</div>
                    <div style="font-weight:700; color:#93c5fd;">{{ $returKeluar->supplier->nama_supplier ?? ($r->pelanggan ?: '-') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Penerimaan Asal (Barang Masuk)</div>
                    <div>
                        @if($returKeluar->barangMasuk)
                            <a href="{{ route('barang-masuk.show', $returKeluar->barangMasuk->id) }}" style="color:var(--accent); text-decoration:underline; font-weight:600;">
                                {{ $returKeluar->barangMasuk->no_transaksi }}
                            </a>
                            <span style="font-size:12px; color:var(--text-muted);">({{ $returKeluar->barangMasuk->tanggal_masuk->format('d/m/Y') }})</span>
                        @else
                            <span style="color:var(--text-muted);">-</span>
                        @endif
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">No. Referensi / Surat Jalan Retur</div>
                    <div>{{ $returKeluar->no_referensi ?: '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Petugas Pencatat</div>
                    <div style="font-weight:600;">{{ $returKeluar->pengguna->nama ?? '-' }}</div>
                </div>
                <div style="grid-column:1/-1;">
                    <div style="font-size:12px; color:var(--text-muted);">Alasan Pengembalian</div>
                    <div style="color:#fca5a5; font-weight:600;">{{ $returKeluar->alasan ?: '-' }}</div>
                </div>
                <div style="grid-column:1/-1;">
                    <div style="font-size:12px; color:var(--text-muted);">Keterangan Tambahan</div>
                    <div>{{ $returKeluar->keterangan ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-boxes-stacked" style="color:var(--accent); margin-right:8px;"></i> Rincian Barang yang Dikeluarkan ke Supplier</h3>
        </div>
        <div class="table-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Kode & Nama Barang</th>
                        <th>Jenis Barang</th>
                        <th style="text-align:right;">Jumlah Retur</th>
                        <th style="text-align:right;">Harga Beli Satuan</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returKeluar->detail as $i => $d)
                    <tr>
                        <td style="color:var(--text-muted);">{{ $i + 1 }}</td>
                        <td>
                            <div style="font-weight:700;">{{ $d->barang->nama_barang ?? '-' }}</div>
                            <div style="font-size:11px; color:var(--text-muted); font-family:monospace;">{{ $d->barang->kode_barang ?? '-' }}</div>
                        </td>
                        <td style="font-size:12px; color:var(--text-muted);">{{ $d->barang->jenisBarang->nama_jenis ?? '-' }}</td>
                        <td style="text-align:right; font-weight:700; color:#f87171;">
                            {{ number_format($d->jumlah) }} {{ $d->barang->satuan ?? 'unit' }}
                        </td>
                        <td style="text-align:right; font-family:monospace;">Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                        <td style="text-align:right; font-weight:700; color:#fca5a5; font-family:monospace;">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="font-weight:700; background:rgba(255,255,255,0.02);">
                        <td colspan="5" style="text-align:right; padding:14px;">Total Nilai Retur Keluar:</td>
                        <td style="text-align:right; padding:14px; color:#fca5a5; font-family:monospace; font-size:16px;">
                            Rp {{ number_format($returKeluar->total, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
