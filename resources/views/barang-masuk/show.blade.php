@extends('layouts.app')

@section('title', 'Detail Barang Masuk')
@section('page-title', 'Detail Transaksi Masuk')
@section('breadcrumb', 'SBS Warehouse / Transaksi / Barang Masuk / ' . $barangMasuk->no_transaksi)

@section('content')
<div style="max-width:960px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:12px;">
            <a href="{{ route('barang-masuk.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <div>
                <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">{{ $barangMasuk->no_transaksi }}</h2>
                <span style="font-size:12.5px; color:var(--text-muted);">Tanggal Penerimaan: {{ $barangMasuk->tanggal_masuk->format('d F Y') }}</span>
            </div>
        </div>
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="fas fa-print"></i> Cetak Bukti Masuk
        </button>
    </div>

    <div class="card" style="margin-bottom:24px;">
        <div class="card-body" style="padding:28px;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:32px; border-bottom:1px solid var(--border); padding-bottom:24px; margin-bottom:24px;">
                <div>
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); font-weight:700; margin-bottom:6px;">Diterima Dari:</div>
                    <div style="font-size:16px; font-weight:700; color:var(--text-primary);">{{ $barangMasuk->supplier->nama_supplier ?? 'Supplier Tidak Diketahui' }}</div>
                    <div style="font-size:13px; color:var(--text-light); margin-top:4px;">{{ $barangMasuk->supplier->alamat ?? '-' }}</div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px;">
                        <i class="fas fa-phone" style="margin-right:4px;"></i> {{ $barangMasuk->supplier->telepon ?? '-' }} | PIC: {{ $barangMasuk->supplier->kontak_person ?? '-' }}
                    </div>
                </div>
                <div>
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); font-weight:700; margin-bottom:6px;">Rincian Surat & Petugas:</div>
                    <div style="font-size:13.5px; margin-bottom:4px;"><strong>No. Surat Jalan:</strong> {{ $barangMasuk->no_surat_jalan ?: 'Tidak Ada' }}</div>
                    <div style="font-size:13.5px; margin-bottom:4px;"><strong>Penerima:</strong> {{ $barangMasuk->pengguna->nama ?? '-' }} ({{ ucfirst($barangMasuk->pengguna->role ?? 'Petugas') }})</div>
                    <div style="font-size:13.5px;"><strong>Catatan:</strong> {{ $barangMasuk->keterangan ?: '-' }}</div>
                </div>
            </div>

            <h4 style="font-size:14px; font-weight:700; margin-bottom:14px;">Daftar Item Barang:</h4>
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th style="text-align:right;">Jumlah</th>
                            <th style="text-align:right;">Harga Beli</th>
                            <th style="text-align:right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($barangMasuk->detail as $index => $item)
                        <tr>
                            <td style="color:var(--text-muted);">{{ $index + 1 }}</td>
                            <td style="font-family:monospace; font-weight:700; color:var(--accent);">{{ $item->barang->kode_barang ?? '-' }}</td>
                            <td style="font-weight:600;">{{ $item->barang->nama_barang ?? '-' }}</td>
                            <td><span class="badge badge-primary">{{ $item->barang->jenisBarang->nama_jenis ?? '-' }}</span></td>
                            <td style="text-align:right; font-weight:700;">{{ number_format($item->jumlah) }} {{ $item->barang->satuan ?? 'Unit' }}</td>
                            <td style="text-align:right;">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                            <td style="text-align:right; font-weight:700; color:#86efac;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" style="text-align:right; font-weight:700; font-size:14px; padding:18px;">TOTAL BIAYA PENGADAAN:</td>
                            <td style="text-align:right; font-size:18px; font-weight:800; color:#86efac; font-family:monospace; padding:18px;">
                                Rp {{ number_format($barangMasuk->total, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @if($barangMasuk->returKeluar->isNotEmpty())
    <div class="card" style="margin-bottom:24px; border:1px solid rgba(245,158,11,0.3); background:rgba(245,158,11,0.03);">
        <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center;">
            <h3><i class="fas fa-rotate-right" style="color:var(--warning); margin-right:8px;"></i> Riwayat Retur Keluar Terkait ({{ $barangMasuk->returKeluar->count() }})</h3>
            <span class="badge badge-warning">Terkait Transaksi Retur</span>
        </div>
        <div class="card-body" style="padding:20px 24px;">
            <p style="font-size:13px; color:var(--text-muted); margin-bottom:14px;">
                Transaksi penerimaan ini memiliki pengembalian barang (retur keluar) ke supplier. Jika ingin membatalkan atau menghapus transaksi penerimaan ini, Anda harus membatalkan/menghapus transaksi retur keluar di bawah terlebih dahulu:
            </p>
            <div style="display:flex; flex-direction:column; gap:10px;">
                @foreach($barangMasuk->returKeluar as $rk)
                    <div style="display:flex; justify-content:space-between; align-items:center; background:rgba(255,255,255,0.03); padding:12px 16px; border-radius:8px; border:1px solid var(--border); flex-wrap:wrap; gap:8px;">
                        <div>
                            <a href="{{ route('retur-keluar.show', $rk->id) }}" style="font-family:monospace; font-weight:700; color:var(--accent); text-decoration:none;">
                                {{ $rk->no_transaksi }}
                            </a>
                            <span style="font-size:12px; color:var(--text-muted); margin-left:8px;">
                                <i class="fas fa-calendar-day" style="font-size:10px;"></i> {{ $rk->tanggal_retur->format('d/m/Y') }}
                            </span>
                            <div style="font-size:12px; color:var(--text-light); margin-top:3px;">
                                Alasan: {{ $rk->alasan ?: '-' }} | Petugas: {{ $rk->pengguna->nama ?? '-' }}
                            </div>
                        </div>
                        <a href="{{ route('retur-keluar.show', $rk->id) }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-eye"></i> Lihat Retur
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
