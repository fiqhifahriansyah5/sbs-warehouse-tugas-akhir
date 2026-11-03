<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Retur Masuk - CV SBS</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin: 0 0 4px; }
        .header p { margin: 2px 0; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #999; padding: 7px 9px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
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
                <td>{{ $t->pelanggan ?: ($t->supplier->nama_supplier ?? '-') }}</td>
                <td>{{ $t->barangKeluar ? $t->barangKeluar->no_transaksi : 'Input Langsung' }}</td>
                <td>{{ $t->alasan ?: '-' }}</td>
                <td>
                    @foreach($t->detail as $d)
                        <div>- {{ $d->barang->nama_barang ?? '-' }} ({{ $d->jumlah }} {{ $d->barang->satuan ?? 'unit' }}) [{{ strtoupper($d->kondisi) }}]</div>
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
            <p><strong>Pimpinan CV SBS</strong></p>
        </div>
        <div>
            <p>Dicetak Oleh,</p><br><br><br>
            <p><strong>{{ auth()->user()->nama ?? 'Petugas Gudang' }}</strong><br>Petugas Gudang</p>
        </div>
    </div>
</body>
</html>
