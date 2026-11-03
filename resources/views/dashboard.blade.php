@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('breadcrumb', 'SBS Warehouse / Dashboard')

@push('styles')
<style>
    .welcome-bar {
        background: linear-gradient(135deg, rgba(29,111,164,0.25) 0%, rgba(0,194,203,0.15) 100%);
        border: 1px solid rgba(29,111,164,0.3);
        border-radius: 16px; padding: 24px 28px;
        display: flex; align-items: center; gap: 20px;
        margin-bottom: 28px; position: relative; overflow: hidden;
    }
    .welcome-bar::before {
        content: ''; position: absolute; right: -30px; top: -30px;
        width: 180px; height: 180px; border-radius: 50%;
        background: rgba(0,194,203,0.08);
    }
    .welcome-icon { font-size: 36px; }
    .welcome-bar h3 { font-size: 18px; font-weight: 700; }
    .welcome-bar p  { font-size: 13px; color: var(--text-light); margin-top: 4px; }

    .section-title {
        font-size: 14px; font-weight: 700; margin-bottom: 16px;
        color: var(--text-light); display: flex; align-items: center; gap: 8px;
    }
    .section-title::after {
        content: ''; flex: 1; height: 1px; background: var(--border);
    }
</style>
@endpush

@section('content')

{{-- Welcome Bar --}}
<div class="welcome-bar">
    <div class="welcome-icon">👋</div>
    <div>
        <h3>Selamat datang, {{ auth()->user()->nama }}!</h3>
        <p>{{ now()->isoFormat('dddd, D MMMM Y [·] HH:mm') }} WIB &mdash;
           Anda masuk sebagai <strong>{{ auth()->user()->role === 'admin' ? 'Administrator' : 'Petugas Gudang' }}</strong></p>
    </div>
</div>

{{-- ─── Stat Cards Utama ─── --}}
<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-box"></i></div>
            <div class="card-label">Total Barang</div>
        </div>
        <div class="card-value">{{ number_format($totalBarang) }}</div>
        <div class="card-sub">Varian produk aktif</div>
    </div>

    <div class="stat-card stat-success">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-arrow-down-to-line"></i></div>
            <div class="card-label">Masuk Bulan Ini</div>
        </div>
        <div class="card-value">{{ number_format($masukBulanIni) }}</div>
        <div class="card-sub">Transaksi penerimaan</div>
    </div>

    <div class="stat-card stat-info">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-arrow-up-from-line"></i></div>
            <div class="card-label">Keluar Bulan Ini</div>
        </div>
        <div class="card-value">{{ number_format($keluarBulanIni) }}</div>
        <div class="card-sub">Transaksi pengeluaran</div>
    </div>

    <div class="stat-card stat-accent">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-coins"></i></div>
            <div class="card-label">Nilai Persediaan</div>
        </div>
        <div class="card-value" style="font-size:20px;">Rp {{ number_format($totalNilaiStok, 0, ',', '.') }}</div>
        <div class="card-sub">Estimasi nilai aset gudang</div>
    </div>
</div>

{{-- ─── Status Pengendalian Persediaan (Safety Stock & ROP) ─── --}}
<div class="section-title"><i class="fas fa-shield-halved"></i> Status Pengendalian Persediaan Berbasis Safety Stock & Reorder Point</div>
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 28px;">
    <div class="stat-card stat-danger" style="background: rgba(239, 68, 68, 0.08); border-color: rgba(239, 68, 68, 0.3);">
        <div class="card-header">
            <div class="card-icon" style="background: rgba(239, 68, 68, 0.2); color: #f87171;"><i class="fas fa-ban"></i></div>
            <div class="card-label">Stok Habis</div>
        </div>
        <div class="card-value" style="color: #f87171;">{{ number_format($stokHabisCount) }}</div>
        <div class="card-sub">Stok = 0 (Darurat pengadaan)</div>
    </div>

    <div class="stat-card stat-danger">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-circle-exclamation"></i></div>
            <div class="card-label">Stok Kritis</div>
        </div>
        <div class="card-value">{{ number_format($stokKritisCount) }}</div>
        <div class="card-sub">0 &lt; Stok &le; Safety Stock</div>
    </div>

    <div class="stat-card stat-warning">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="card-label">Stok Menipis</div>
        </div>
        <div class="card-value">{{ number_format($stokMenipisCount) }}</div>
        <div class="card-sub">Safety Stock &lt; Stok &le; ROP</div>
    </div>

    <div class="stat-card stat-success">
        <div class="card-header">
            <div class="card-icon"><i class="fas fa-circle-check"></i></div>
            <div class="card-label">Stok Aman</div>
        </div>
        <div class="card-value">{{ number_format($stokAmanCount) }}</div>
        <div class="card-sub">Stok &gt; ROP (Mencukupi)</div>
    </div>
</div>

{{-- ─── Charts ─── --}}
<div class="section-title"><i class="fas fa-chart-bar"></i> Tren Transaksi 6 Bulan Terakhir</div>
<div class="section-grid" style="margin-bottom:28px;">
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-arrow-down-to-line" style="color:var(--success);margin-right:8px"></i> Barang Masuk</h3>
        </div>
        <div class="card-body">
            <div class="chart-wrapper">
                <canvas id="chartMasuk"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-arrow-up-from-line" style="color:var(--info);margin-right:8px"></i> Barang Keluar</h3>
        </div>
        <div class="card-body">
            <div class="chart-wrapper">
                <canvas id="chartKeluar"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- ─── Tables ─── --}}
<div class="section-grid">
    {{-- Barang Perlu Tindakan Pengadaan (Habis, Kritis, Menipis) --}}
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-triangle-exclamation" style="color:var(--warning);margin-right:8px"></i>Barang Perlu Tindakan Pengadaan</h3>
            <a href="{{ route('barang.index') }}" class="see-all">Lihat semua &rarr;</a>
        </div>
        <div class="table-responsive">
            @if($barangPeringatan->isEmpty())
                <div style="padding:40px;text-align:center;color:var(--text-muted)">
                    <i class="fas fa-check-circle" style="font-size:32px;color:var(--success);margin-bottom:10px;display:block"></i>
                    Semua stok barang dalam kondisi aman (Stok &gt; ROP)
                </div>
            @else
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th style="text-align:right;">Stok Fisik</th>
                            <th style="text-align:right;">Safety Stock</th>
                            <th style="text-align:right;">ROP</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($barangPeringatan as $b)
                        @php
                            $p = $b->latest_pengendalian;
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:13px">{{ $b->nama_barang }}</div>
                                <div style="font-size:11px;color:var(--text-muted)">{{ $b->kode_barang }}</div>
                            </td>
                            <td style="font-weight:700; text-align:right; color:{{ in_array($b->status_stok, ['habis', 'kritis']) ? 'var(--danger)' : 'var(--warning)' }};">
                                {{ number_format($b->stok) }} <span style="font-size:10px; color:var(--text-muted);">{{ $b->satuan }}</span>
                            </td>
                            <td style="text-align:right; color:var(--text-light); font-weight:600;">
                                {{ $p ? number_format($p->safety_stock) : '-' }}
                            </td>
                            <td style="text-align:right; color:var(--accent); font-weight:600;">
                                {{ $p ? number_format($p->reorder_point) : '-' }}
                            </td>
                            <td>
                                @if($b->status_stok === 'habis')
                                    <span class="badge badge-danger" style="background:rgba(239,68,68,0.25); color:#f87171;"><i class="fas fa-ban"></i> Habis</span>
                                @elseif($b->status_stok === 'kritis')
                                    <span class="badge badge-danger"><i class="fas fa-circle-exclamation"></i> Kritis</span>
                                @elseif(in_array($b->status_stok, ['menipis', 'warning']))
                                    <span class="badge badge-warning"><i class="fas fa-triangle-exclamation"></i> Menipis</span>
                                @else
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Aman</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- Transaksi Terbaru --}}
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-clock-rotate-left" style="color:var(--primary-light);margin-right:8px"></i>Transaksi Terbaru</h3>
        </div>
        <div class="table-responsive">
            @if($transaksiTerbaru->isEmpty())
                <div style="padding:40px;text-align:center;color:var(--text-muted)">
                    <i class="fas fa-inbox" style="font-size:32px;margin-bottom:10px;display:block"></i>
                    Belum ada transaksi
                </div>
            @else
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tipe</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaksiTerbaru as $t)
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:13px;font-family:monospace">{{ $t['no'] }}</div>
                                <div style="font-size:11px;color:var(--text-muted)">{{ $t['info'] }}</div>
                            </td>
                            <td>
                                @if($t['tipe'] === 'masuk')
                                    <span class="badge badge-success"><i class="fas fa-arrow-down"></i> Masuk</span>
                                @elseif($t['tipe'] === 'keluar')
                                    <span class="badge badge-info"><i class="fas fa-arrow-up"></i> Keluar</span>
                                @elseif($t['tipe'] === 'adjustment')
                                    <span class="badge badge-warning"><i class="fas fa-sliders"></i> Adjustment</span>
                                @elseif($t['tipe'] === 'retur_masuk')
                                    <span class="badge badge-primary"><i class="fas fa-rotate-left"></i> Retur Masuk</span>
                                @elseif($t['tipe'] === 'retur_keluar')
                                    <span class="badge badge-danger"><i class="fas fa-rotate-right"></i> Retur Keluar</span>
                                @endif
                            </td>
                            <td style="color:var(--text-muted);font-size:12px">{{ \Carbon\Carbon::parse($t['tanggal'])->format('d M Y') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const LABELS = @json(array_keys($grafikMasuk));
const MASUK  = @json(array_values($grafikMasuk));
const KELUAR = @json(array_values($grafikKeluar));

function getChartThemeOptions(theme) {
    const isLight = theme === 'light';
    const gridColor = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.04)';
    const tickColor = isLight ? '#475569' : '#64748b';
    const tooltipBg = isLight ? 'rgba(15, 23, 42, 0.95)' : 'rgba(10, 14, 26, 0.95)';
    const tooltipBorder = isLight ? '#cbd5e1' : 'rgba(255, 255, 255, 0.08)';

    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: tooltipBg,
                titleColor: '#f1f5f9',
                bodyColor: '#cbd5e1',
                borderColor: tooltipBorder,
                borderWidth: 1,
                padding: 12,
                cornerRadius: 8
            }
        },
        scales: {
            x: {
                grid: { color: gridColor },
                ticks: { color: tickColor, font: { size: 11 } }
            },
            y: {
                grid: { color: gridColor },
                ticks: { color: tickColor, font: { size: 11 }, stepSize: 1 },
                beginAtZero: true
            }
        }
    };
}

const currentAppTheme = document.documentElement.getAttribute('data-theme') || 'dark';

const chartMasuk = new Chart(document.getElementById('chartMasuk'), {
    type: 'bar',
    data: {
        labels: LABELS,
        datasets: [{
            label: 'Barang Masuk',
            data: MASUK,
            backgroundColor: 'rgba(34,197,94,0.25)',
            borderColor: '#22c55e',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: getChartThemeOptions(currentAppTheme)
});

const chartKeluar = new Chart(document.getElementById('chartKeluar'), {
    type: 'bar',
    data: {
        labels: LABELS,
        datasets: [{
            label: 'Barang Keluar',
            data: KELUAR,
            backgroundColor: 'rgba(59,130,246,0.25)',
            borderColor: '#3b82f6',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: getChartThemeOptions(currentAppTheme)
});

window.addEventListener('themeChanged', function(e) {
    const updatedOptions = getChartThemeOptions(e.detail.theme);
    [chartMasuk, chartKeluar].forEach(function(chart) {
        if (chart) {
            chart.options = updatedOptions;
            chart.update();
        }
    });
});
</script>
@endpush
