@extends('layouts.app')

@section('title', 'Detail Retur Masuk #' . $returMasuk->no_transaksi)
@section('page-title', 'Detail Retur Masuk')
@section('breadcrumb', 'SBS Warehouse / Retur Masuk / Detail')

@section('content')
<div style="max-width:960px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h2 style="font-size:20px; font-weight:800;">Detail Retur Masuk (dari Pelanggan)</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">No. Transaksi: <strong style="color:var(--accent);">{{ $returMasuk->no_transaksi }}</strong></p>
        </div>
        <a href="{{ route('retur-masuk.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-title-bar">
            <h3><i class="fas fa-circle-info" style="color:#86efac; margin-right:8px;"></i> Informasi Retur Masuk</h3>
        </div>
        <div class="card-body" style="padding:24px;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">No. Transaksi Retur</div>
                    <div style="font-family:monospace; font-weight:700; font-size:15px; color:var(--accent);">{{ $returMasuk->no_transaksi }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Tanggal Retur</div>
                    <div style="font-weight:600;">{{ $returMasuk->tanggal_retur->format('d F Y') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Pelanggan / Pengirim</div>
                    <div style="font-weight:700; color:#86efac;">{{ $returMasuk->pelanggan ?: ($returMasuk->supplier->nama_supplier ?? '-') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Transaksi Pengeluaran Asal (Barang Keluar)</div>
                    <div>
                        @if($returMasuk->barangKeluar)
                            <a href="{{ route('barang-keluar.show', $returMasuk->barangKeluar->id) }}" style="color:var(--accent); text-decoration:underline; font-weight:600;">
                                {{ $returMasuk->barangKeluar->no_transaksi }}
                            </a>
                            <span style="font-size:12px; color:var(--text-muted);">({{ $returMasuk->barangKeluar->tanggal_keluar->format('d/m/Y') }})</span>
                        @else
                            <span style="color:var(--text-muted); font-size:13px;">Input Langsung / Tanpa Referensi</span>
                        @endif
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">No. Referensi / Surat Jalan Retur</div>
                    <div>{{ $returMasuk->no_referensi ?: '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-muted);">Petugas Pencatat</div>
                    <div style="font-weight:600;">{{ $returMasuk->pengguna->nama ?? '-' }}</div>
                </div>
                <div style="grid-column:1/-1;">
                    <div style="font-size:12px; color:var(--text-muted);">Alasan Pengembalian</div>
                    <div style="color:#86efac; font-weight:600;">{{ $returMasuk->alasan ?: '-' }}</div>
                </div>
                <div style="grid-column:1/-1;">
                    <div style="font-size:12px; color:var(--text-muted);">Keterangan Tambahan</div>
                    <div>{{ $returMasuk->keterangan ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-boxes-stacked" style="color:var(--accent); margin-right:8px;"></i> Rincian Barang yang Diterima Kembali</h3>
        </div>
        <div class="table-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Kode & Nama Barang</th>
                        <th>Kondisi Fisik</th>
                        <th>Status Efek Stok</th>
                        <th style="text-align:right;">Jumlah Retur</th>
                        <th style="text-align:right;">Harga Satuan</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returMasuk->detail as $i => $d)
                    <tr>
                        <td style="color:var(--text-muted);">{{ $i + 1 }}</td>
                        <td>
                            <div style="font-weight:700;">{{ $d->barang->nama_barang ?? '-' }}</div>
                            <div style="font-size:11px; color:var(--text-muted); font-family:monospace;">{{ $d->barang->kode_barang ?? '-' }} &bull; {{ $d->barang->satuan ?? 'unit' }}</div>
                        </td>
                        <td>
                            @if($d->kondisi === 'layak')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#86efac; padding:4px 10px; border-radius:12px; font-weight:700;">
                                    <i class="fas fa-circle-check"></i> Layak Pakai
                                </span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#fca5a5; padding:4px 10px; border-radius:12px; font-weight:700;">
                                    <i class="fas fa-circle-exclamation"></i> Rusak / Karantina
                                </span>
                            @endif
                        </td>
                        <td style="font-size:12px;">
                            @if($d->kondisi === 'layak')
                                <span style="color:#86efac;">+{{ $d->jumlah }} {{ $d->barang->satuan ?? 'unit' }} ke Stok Siap Jual</span>
                            @else
                                <span style="color:var(--text-muted);">Tidak menambah stok tersedia</span>
                            @endif
                        </td>
                        <td style="text-align:right; font-weight:700; color:#86efac;">
                            {{ number_format($d->jumlah) }} {{ $d->barang->satuan ?? 'unit' }}
                        </td>
                        <td style="text-align:right; font-family:monospace;">Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                        <td style="text-align:right; font-weight:700; color:#86efac; font-family:monospace;">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="font-weight:700; background:rgba(255,255,255,0.02);">
                        <td colspan="6" style="text-align:right; padding:14px;">Total Nilai Retur Masuk:</td>
                        <td style="text-align:right; padding:14px; color:#86efac; font-family:monospace; font-size:16px;">
                            Rp {{ number_format($returMasuk->total, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
