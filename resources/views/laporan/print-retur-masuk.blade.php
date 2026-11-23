<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Retur Masuk - CV. SARI BUMI SAKTI (SBS)</title>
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
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Cetak Sekarang</button>
        <button onclick="window.close()" style="padding: 8px 16px; cursor: pointer;">Tutup Jendela</button>
    </div>

    <div class="header">
        <h1>CV. SARI BUMI SAKTI (SBS)</h1>
        <p>Laporan Retur Masuk (Penerimaan Pengembalian Barang dari Pelanggan)</p>
        <p style="font-size: 11px;">Periode: {{ date('d F Y', strtotime($startDate)) }} s/d {{ date('d F Y', strtotime($endDate)) }}</p>
    </div>

    @if(isset($rekapJenis) && $rekapJenis->count() > 0)
    <div class="section-title">I. Rekapitulasi Retur Masuk Berdasarkan Jenis Barang</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Jenis Barang</th>
                <th class="text-center">Jumlah Transaksi</th>
                <th class="text-right">Kondisi Layak (per Satuan)</th>
                <th class="text-right">Kondisi Rusak (per Satuan)</th>
                <th class="text-right">Total Retur (per Satuan)</th>
                <th class="text-right">Total Nilai (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rekapJenis as $idx => $r)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td><strong>{{ $r['nama_jenis'] }}</strong></td>
                <td class="text-center">{{ $r['jumlah_transaksi'] }} Transaksi</td>
                <td class="text-right" style="color:#166534;"><strong>{{ $r['rincian_layak'] }}</strong></td>
                <td class="text-right" style="color:#991b1b;"><strong>{{ $r['rincian_rusak'] }}</strong></td>
                <td class="text-right"><strong>{{ $r['rincian_total'] }}</strong></td>
                <td class="text-right">Rp {{ number_format($r['total_nominal'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #fafafa;">
                <td colspan="2" class="text-right">TOTAL RETUR MASUK:</td>
                <td class="text-center">{{ $totalTransaksi }} Transaksi</td>
                <td class="text-right" style="color:#166534;">{{ number_format($totalLayak) }} Unit Layak</td>
                <td class="text-right" style="color:#991b1b;">{{ number_format($totalRusak) }} Unit Rusak</td>
                <td class="text-right">{{ number_format($totalKuantitas) }} Total Unit</td>
                <td class="text-right">Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
    @endif

    <div class="section-title" style="margin-top: 24px;">II. Rincian Detail Transaksi Retur Masuk</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>No. Transaksi</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Pengeluaran Asal</th>
                <th>Alasan</th>
                <th>Rincian Barang & Kondisi</th>
                <th class="text-right">Total Nilai (Rp)</th>
                <th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksiList as $index => $t)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td style="font-family: monospace;">{{ $t->no_transaksi }}</td>
                <td>{{ $t->tanggal_retur->format('d/m/Y') }}</td>
                <td>{{ $t->pelanggan }}</td>
                <td>{{ $t->barangKeluar->no_transaksi ?? '-' }}</td>
                <td>{{ $t->alasan ?: '-' }}</td>
                <td>
                    @foreach($t->detail as $d)
                        <div>
                            - {{ $d->barang->nama_barang ?? '-' }}
                            ({{ number_format($d->jumlah) }} {{ $d->barang->satuan ?? '' }})
                            <span style="font-size: 10px; font-weight: bold; color: {{ $d->kondisi === 'layak' ? '#166534' : '#991b1b' }};">
                                [{{ strtoupper($d->kondisi) }}]
                            </span>
                        </div>
                    @endforeach
                </td>
                <td class="text-right">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                <td>{{ $t->pengguna->nama ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #fafafa;">
                <td colspan="7" class="text-right">TOTAL RETUR MASUK ({{ $totalTransaksi }} Transaksi, {{ number_format($totalKuantitas) }} Unit):</td>
                <td class="text-right">Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <div>
            <p>Mengetahui,</p><br><br><br>
            <p><strong>Pimpinan CV. Sari Bumi Sakti (SBS)</strong></p>
        </div>
        <div>
            <p>Dicetak Oleh,</p><br><br><br>
            <p><strong>{{ auth()->user()->nama ?? 'Petugas Gudang' }}</strong><br>Petugas Gudang</p>
        </div>
    </div>
</body>
</html>
