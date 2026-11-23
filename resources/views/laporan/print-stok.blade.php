<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Stok - CV. SARI BUMI SAKTI (SBS)</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin: 0 0 4px; }
        .header p { margin: 2px 0; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #999; padding: 7px 9px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-title { font-size: 13px; margin: 18px 0 6px; font-weight: bold; text-transform: uppercase; color: #222; }
        .footer { margin-top: 40px; display: flex; justify-content: space-between; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Cetak Sekarang</button>
        <button onclick="window.close()" style="padding: 8px 16px; cursor: pointer;">Tutup Jendela</button>
    </div>

    <div class="header">
        <h1>CV. SARI BUMI SAKTI (SBS)</h1>
        <p>Laporan Rekapitulasi Stok Inventaris Pergudangan</p>
        <p style="font-size: 11px;">Tanggal Cetak: {{ now()->isoFormat('D MMMM Y, HH:mm') }} WIB</p>
    </div>

    @if(isset($rekapJenis) && $rekapJenis->count() > 0)
    <div class="section-title">I. Rekapitulasi Stok Berdasarkan Jenis Barang</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Jenis Barang</th>
                <th class="text-center">Jumlah Item</th>
                <th class="text-right">Total Stok per Satuan</th>
                <th class="text-right">Total Nilai Aset</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rekapJenis as $idx => $r)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td><strong>{{ $r['nama_jenis'] }}</strong></td>
                <td class="text-center">{{ $r['jumlah_item'] }} Produk</td>
                <td class="text-right"><strong>{{ $r['rincian_satuan'] }}</strong></td>
                <td class="text-right">Rp {{ number_format($r['total_nilai'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #fafafa;">
                <td colspan="2" class="text-right">TOTAL KESELURUHAN:</td>
                <td class="text-center">{{ $barangList->count() }} Produk</td>
                <td class="text-right">{{ number_format($totalStokFisik) }} Unit Fisik</td>
                <td class="text-right">Rp {{ number_format($totalNilaiAset, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
    @endif

    <div class="section-title" style="margin-top: 24px;">II. Rincian Detail Stok Barang</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Kode</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Kemasan</th>
                <th class="text-right">Stok Fisik</th>
                <th class="text-right">Safety Stock</th>
                <th class="text-right">ROP</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Total Nilai Aset</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($barangList as $index => $b)
            @php $p = $b->latest_pengendalian; @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td style="font-family: monospace;">{{ $b->kode_barang }}</td>
                <td>{{ $b->nama_barang }}</td>
                <td>{{ $b->jenisBarang->nama_jenis ?? '-' }}</td>
                <td>{{ $b->kemasan ?: '-' }}</td>
                <td class="text-right"><strong>{{ number_format($b->stok) }}</strong> {{ $b->satuan }}</td>
                <td class="text-right">{{ $p ? number_format($p->safety_stock) : '-' }}</td>
                <td class="text-right">{{ $p ? number_format($p->reorder_point) : '-' }}</td>
                <td class="text-right">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($b->stok * $b->harga_beli, 0, ',', '.') }}</td>
                <td class="text-center" style="font-weight: bold; font-size: 10px;">{{ $b->status_label }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #fafafa;">
                <td colspan="5" class="text-right">TOTAL KESELURUHAN:</td>
                <td class="text-right">{{ number_format($totalStokFisik) }} Unit Fisik</td>
                <td colspan="3"></td>
                <td class="text-right">Rp {{ number_format($totalNilaiAset, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <div>
            <p>Mengetahui,</p>
            <br><br><br>
            <p><strong>Pimpinan CV. Sari Bumi Sakti (SBS)</strong></p>
        </div>
        <div>
            <p>Dicetak Oleh,</p>
            <br><br><br>
            <p><strong>{{ auth()->user()->nama ?? 'Petugas Gudang' }}</strong><br>Petugas / Pengelola Gudang</p>
        </div>
    </div>
</body>
</html>
