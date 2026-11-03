<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Adjustment Stok - CV SBS</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin: 0 0 4px; }
        .header p { margin: 2px 0; color: #555; }
        .summary { display: flex; gap: 20px; margin-bottom: 16px; }
        .summary-item { border: 1px solid #ccc; border-radius: 4px; padding: 10px 16px; text-align: center; flex: 1; }
        .summary-item .label { font-size: 11px; color: #666; }
        .summary-item .value { font-size: 18px; font-weight: bold; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #999; padding: 7px 9px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge-plus { background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 10px; font-size: 11px; }
        .badge-minus { background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 11px; }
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
        <h1>CV. SUMBER BERKAH SEJAHTERA (SBS)</h1>
        <p>Laporan Adjustment Stok Barang</p>
        <p style="font-size: 11px;">Periode: {{ date('d F Y', strtotime($startDate)) }} s/d {{ date('d F Y', strtotime($endDate)) }}</p>
    </div>

    <div class="summary">
        <div class="summary-item">
            <div class="label">Total Transaksi</div>
            <div class="value">{{ $totalTransaksi }}</div>
        </div>
        <div class="summary-item">
            <div class="label">Penambahan Stok</div>
            <div class="value" style="color:#166534;">{{ $totalPenambahan }}</div>
        </div>
        <div class="summary-item">
            <div class="label">Pengurangan Stok</div>
            <div class="value" style="color:#991b1b;">{{ $totalPengurangan }}</div>
        </div>
        <div class="summary-item">
            <div class="label">Total Unit Disesuaikan</div>
            <div class="value">{{ number_format($totalKuantitas) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>No. Transaksi</th>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Alasan</th>
                <th>Rincian Barang</th>
                <th class="text-right">Total Nilai (Rp)</th>
                <th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksiList as $index => $t)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td style="font-family: monospace;">{{ $t->no_transaksi }}</td>
                <td>{{ $t->tanggal_adjustment->format('d/m/Y') }}</td>
                <td>
                    @if($t->jenis === 'penambahan')
                        <span class="badge-plus">+ Penambahan</span>
                    @else
                        <span class="badge-minus">- Pengurangan</span>
                    @endif
                </td>
                <td>{{ $t->alasan ?: '-' }}</td>
                <td>
                    @foreach($t->detail as $d)
                        <div>- {{ $d->barang->nama_barang ?? '-' }} ({{ $t->jenis === 'penambahan' ? '+' : '-' }}{{ $d->jumlah }} {{ $d->barang->satuan ?? 'unit' }})</div>
                    @endforeach
                </td>
                <td class="text-right">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                <td>{{ $t->pengguna->nama ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #fafafa;">
                <td colspan="7" class="text-right">Total Transaksi: {{ $totalTransaksi }}</td>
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
            <p><strong>{{ auth()->user()->nama }}</strong><br>Petugas Gudang</p>
        </div>
    </div>
</body>
</html>
