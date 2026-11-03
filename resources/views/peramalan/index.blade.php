@extends('layouts.app')

@section('title', 'Peramalan SES')
@section('page-title', 'Peramalan Permintaan (SES)')
@section('breadcrumb', 'SBS Warehouse / Pengendalian / Peramalan SES')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Single Exponential Smoothing (SES)</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">
            Kalkulasi peramalan kebutuhan stok berbasis riwayat pengeluaran riil penjualan dengan evaluasi komparatif 9 kandidat alpha (&alpha; = 0.1 s.d. 0.9) berdasarkan akurasi MAD, MSE, dan MAPE.
        </p>
    </div>
</div>

<!-- PARAMETER FORM -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-title-bar">
        <h3><i class="fas fa-sliders" style="color:var(--primary-light); margin-right:8px;"></i> Parameter Peramalan SES</h3>
    </div>
    <div class="card-body" style="padding:20px 24px;">
        <form method="GET" action="{{ route('peramalan.index') }}" id="formParamSes" style="display:grid; grid-template-columns:1.8fr 1.3fr 1.1fr 1fr auto; gap:16px; align-items:end;">
            <div class="form-group" style="margin-bottom:0;">
                <label>Pilih Komoditas Produk (Stok &gt; 0)</label>
                <select name="barang_id" class="form-control" onchange="this.form.submit()">
                    @forelse($barangList as $b)
                        <option value="{{ $b->id }}" {{ $selectedBarangId == $b->id ? 'selected' : '' }}>
                            {{ $b->kode_barang }} - {{ $b->nama_barang }} (Stok: {{ $b->stok }} {{ $b->satuan }})
                        </option>
                    @empty
                        <option value="">Tidak ada komoditas dengan stok aktif</option>
                    @endforelse
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label>Metode Pemilihan Alpha</label>
                <select name="mode" id="modeSelect" class="form-control" onchange="onModeChange(this.value)">
                    <option value="otomatis" {{ $mode === 'otomatis' ? 'selected' : '' }}>
                        ★ Mode Otomatis (Rekomendasi Sistem)
                    </option>
                    <option value="manual" {{ $mode === 'manual' ? 'selected' : '' }}>
                        ⚙ Mode Manual (Pilih Alpha Sendiri)
                    </option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;" id="alphaFormGroup">
                <label>Konstanta Alpha (&alpha;)</label>
                <select name="alpha" id="alphaSelect" class="form-control" {{ $mode === 'otomatis' ? 'disabled' : '' }} onchange="this.form.submit()">
                    @for($a = 0.1; $a <= 0.9; $a += 0.1)
                        @php $val = round($a, 1); @endphp
                        <option value="{{ $val }}" {{ abs($alpha - $val) < 0.01 ? 'selected' : '' }}>
                            &alpha; = {{ $val }} {{ (isset($bestAlpha) && abs($bestAlpha - $val) < 0.01) ? '(Rekomendasi)' : '' }}
                        </option>
                    @endfor
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label>Tahun Analisis</label>
                <select name="tahun" class="form-control" onchange="this.form.submit()">
                    @for($y = now()->year; $y >= now()->year - 2; $y--)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="height:42px;">
                <i class="fas fa-calculator"></i> Hitung SES
            </button>
        </form>
    </div>
</div>

@if($selectedBarang)
    {{-- ALERT BANNER STATUS KECUKUPAN DATA & MODE AKTIF --}}
    @if($hasData)
        @if($mode === 'otomatis')
            @if($sumberAlpha === 'optimasi')
                <div style="margin-bottom:24px; background:rgba(34,197,94,0.08); border:1px solid rgba(34,197,94,0.3); border-radius:12px; padding:18px 22px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:14px;">
                        <div style="width:44px; height:44px; border-radius:10px; background:rgba(34,197,94,0.2); display:flex; align-items:center; justify-content:center; color:var(--success); font-size:20px; flex-shrink:0;">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div>
                            <div style="font-weight:700; color:var(--text-primary); font-size:14.5px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <span>Mode Otomatis: Hasil Optimasi Sistem</span>
                                <span class="badge badge-success"><i class="fas fa-check-circle"></i> &alpha; = {{ number_format($bestAlpha, 1) }} Rekomendasi Optimal</span>
                                <span class="badge badge-primary" style="font-size:11px;">{{ $statusLabel }}</span>
                            </div>
                            <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px; line-height:1.4;">
                                {{ $selectionReason }}
                            </div>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarang->id, 'tahun' => $tahun, 'mode' => 'manual', 'alpha' => $alpha]) }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-sliders"></i> Beralih ke Mode Manual
                        </a>
                    </div>
                </div>
            @elseif($sumberAlpha === 'optimasi_awal')
                <div style="margin-bottom:24px; background:rgba(245,158,11,0.08); border:1px solid rgba(245,158,11,0.3); border-radius:12px; padding:18px 22px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:14px;">
                            <div style="width:44px; height:44px; border-radius:10px; background:rgba(245,158,11,0.2); display:flex; align-items:center; justify-content:center; color:var(--warning); font-size:20px; flex-shrink:0;">
                                <i class="fas fa-wand-magic-sparkles"></i>
                            </div>
                            <div>
                                <div style="font-weight:700; color:var(--text-primary); font-size:14.5px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <span>Mode Otomatis: Rekomendasi Awal (Data Terbatas)</span>
                                    <span class="badge badge-warning"><i class="fas fa-triangle-exclamation"></i> &alpha; = {{ number_format($bestAlpha, 1) }} Rekomendasi Sementara</span>
                                    <span class="badge badge-secondary" style="font-size:11px;">{{ $statusLabel }}</span>
                                </div>
                                <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px; line-height:1.4;">
                                    {{ $selectionReason }}
                                </div>
                            </div>
                        </div>
                        <div>
                            <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarang->id, 'tahun' => $tahun, 'mode' => 'manual', 'alpha' => $alpha]) }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-sliders"></i> Beralih ke Mode Manual
                            </a>
                        </div>
                    </div>
                    @if($warningMessage)
                        <div style="margin-top:12px; padding:10px 14px; background:rgba(245,158,11,0.12); border-radius:8px; font-size:12px; color:#fde68a; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-circle-info"></i>
                            <span>{{ $warningMessage }}</span>
                        </div>
                    @endif
                </div>
            @else
                <div style="margin-bottom:24px; background:rgba(148,163,184,0.10); border:1px solid rgba(148,163,184,0.25); border-radius:12px; padding:18px 22px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:14px;">
                            <div style="width:44px; height:44px; border-radius:10px; background:rgba(148,163,184,0.18); display:flex; align-items:center; justify-content:center; color:var(--text-light); font-size:20px; flex-shrink:0;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <div style="font-weight:700; color:var(--text-primary); font-size:14.5px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <span>Mode Otomatis: Alpha Sementara (Fallback)</span>
                                    <span class="badge badge-secondary"><i class="fas fa-shield"></i> &alpha; = {{ number_format($bestAlpha, 1) }} Alpha Operasional Sementara</span>
                                    <span class="badge badge-warning" style="font-size:11px;">{{ $statusLabel }}</span>
                                </div>
                                <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px; line-height:1.4;">
                                    {{ $selectionReason }}
                                </div>
                            </div>
                        </div>
                        <div>
                            <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarang->id, 'tahun' => $tahun, 'mode' => 'manual', 'alpha' => $alpha]) }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-sliders"></i> Beralih ke Mode Manual
                            </a>
                        </div>
                    </div>
                    @if($warningMessage)
                        <div style="margin-top:12px; padding:10px 14px; background:rgba(239,68,68,0.10); border:1px solid rgba(239,68,68,0.2); border-radius:8px; font-size:12px; color:#fca5a5; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-triangle-exclamation"></i>
                            <span>{{ $warningMessage }}</span>
                        </div>
                    @endif
                </div>
            @endif
        @else
            {{-- MODE MANUAL AKTIF --}}
            <div style="margin-bottom:24px; background:rgba(59,130,246,0.08); border:1px solid rgba(59,130,246,0.3); border-radius:12px; padding:18px 22px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:14px;">
                    <div style="width:44px; height:44px; border-radius:10px; background:rgba(59,130,246,0.2); display:flex; align-items:center; justify-content:center; color:var(--info); font-size:20px; flex-shrink:0;">
                        <i class="fas fa-hand"></i>
                    </div>
                    <div>
                        <div style="font-weight:700; color:var(--text-primary); font-size:14.5px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span>Mode Manual Aktif</span>
                            <span class="badge badge-info"><i class="fas fa-user-check"></i> &alpha; = {{ number_format($alpha, 1) }} Pilihan Pengguna</span>
                            @if(isset($allAlphaResults[number_format($bestAlpha, 1)]))
                                <span class="badge badge-success" style="font-size:11px;">Rekomendasi Sistem: &alpha; = {{ number_format($bestAlpha, 1) }}</span>
                            @endif
                        </div>
                        <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px; line-height:1.4;">
                            Perhitungan saat ini menggunakan alpha pilihan manual Anda (&alpha; = {{ number_format($alpha, 1) }}).
                            @if($canEvaluate && isset($allAlphaResults[number_format($bestAlpha, 1)]))
                                Berdasarkan evaluasi sistem, rekomendasi otomatis adalah <strong>&alpha; = {{ number_format($bestAlpha, 1) }}</strong> (MAD: {{ number_format($allAlphaResults[number_format($bestAlpha, 1)]['metrics']['mad'] ?? 0, 2) }}, MSE: {{ number_format($allAlphaResults[number_format($bestAlpha, 1)]['metrics']['mse'] ?? 0, 2) }}).
                            @else
                                Evaluasi akurasi sistem belum dapat menyimpulkan alpha optimal karena keterbatasan data historis.
                            @endif
                        </div>
                    </div>
                </div>
                <div>
                    <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarang->id, 'tahun' => $tahun, 'mode' => 'otomatis']) }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-wand-magic-sparkles"></i> Terapkan Mode Otomatis (&alpha; = {{ number_format($bestAlpha, 1) }})
                    </a>
                </div>
            </div>
        @endif
    @endif

    <!-- STAT METRICS AKURASI & OBSERVASI -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom:24px;">
        <div class="stat-card stat-accent">
            <div class="card-header">
                <span class="card-label">Ramalan Target (F<sub>t+1</sub>)</span>
                <div class="card-icon"><i class="fas fa-bullseye"></i></div>
            </div>
            <div class="card-value" style="color:var(--accent);">
                {{ number_format($nextForecast, 2) }}
                <span style="font-size:13px; color:var(--text-muted); font-weight:normal;">{{ $selectedBarang->satuan }}</span>
            </div>
            <div class="card-sub">
                @if($nextMonthName)
                    Target: <strong>{{ $nextMonthName }} {{ $targetYear }}</strong>
                @else
                    Belum ada data transaksi
                @endif
            </div>
        </div>

        <div class="stat-card stat-primary">
            <div class="card-header">
                <span class="card-label">Konstanta Alpha (&alpha;)</span>
                <div class="card-icon"><i class="fas fa-wave-square"></i></div>
            </div>
            <div class="card-value" style="display:flex; align-items:baseline; gap:8px;">
                <span>{{ number_format($alpha, 1) }}</span>
                @if($mode === 'otomatis')
                    @if($sumberAlpha === 'optimasi')
                        <span class="badge badge-success" style="font-size:10.5px; padding:2px 8px;">Optimal</span>
                    @elseif($sumberAlpha === 'optimasi_awal')
                        <span class="badge badge-warning" style="font-size:10.5px; padding:2px 8px;">Awal</span>
                    @else
                        <span class="badge badge-secondary" style="font-size:10.5px; padding:2px 8px;">Sementara</span>
                    @endif
                @else
                    <span class="badge badge-info" style="font-size:10.5px; padding:2px 8px;">Manual</span>
                @endif
            </div>
            <div class="card-sub">
                Sumber: <strong>{{ ucfirst($sumberAlpha) }}</strong> (Mode: {{ ucfirst($mode) }})
            </div>
        </div>

        <div class="stat-card stat-info">
            <div class="card-header">
                <span class="card-label">MAD (Deviasi Absolut)</span>
                <div class="card-icon"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="card-value">{{ number_format($metrics['mad'], 2) }}</div>
            <div class="card-sub">Kriteria utama seleksi alpha (unit)</div>
        </div>

        <div class="stat-card stat-secondary">
            <div class="card-header">
                <span class="card-label">MSE (Mean Squared Error)</span>
                <div class="card-icon"><i class="fas fa-square-root-variable"></i></div>
            </div>
            <div class="card-value">{{ number_format($metrics['mse'], 2) }}</div>
            <div class="card-sub">Kriteria pemecah seri akurasi</div>
        </div>

        <div class="stat-card {{ $metrics['is_mape_valid'] ? ($metrics['mape'] <= 20 ? 'stat-success' : 'stat-warning') : 'stat-secondary' }}">
            <div class="card-header">
                <span class="card-label">MAPE (Akurasi Relatif)</span>
                <div class="card-icon"><i class="fas fa-percentage"></i></div>
            </div>
            <div class="card-value">
                @if($metrics['is_mape_valid'])
                    {{ number_format($metrics['mape'], 2) }}%
                @else
                    <span style="font-size:17px; color:var(--text-muted);">N/A</span>
                @endif
            </div>
            <div class="card-sub">
                @if($metrics['is_mape_valid'])
                    @if($metrics['mape'] <= 10)
                        <span style="color:#86efac; font-weight:700;"><i class="fas fa-circle-check"></i> Akurasi Sangat Tinggi (&le;10%)</span>
                    @elseif($metrics['mape'] <= 20)
                        <span style="color:#86efac; font-weight:700;"><i class="fas fa-check"></i> Akurasi Baik (10-20%)</span>
                    @elseif($metrics['mape'] <= 50)
                        <span style="color:#fde68a; font-weight:700;"><i class="fas fa-triangle-exclamation"></i> Layak (20-50%)</span>
                    @else
                        <span style="color:#fca5a5; font-weight:700;"><i class="fas fa-triangle-exclamation"></i> Deviasi Tinggi (>50%)</span>
                    @endif
                @else
                    Aktual nol dikecualikan
                @endif
            </div>
        </div>

        <div class="stat-card stat-primary">
            <div class="card-header">
                <span class="card-label">Ketersediaan Data</span>
                <div class="card-icon"><i class="fas fa-database"></i></div>
            </div>
            <div class="card-value" style="font-size:20px;">
                {{ $bulanObservasi }} <span style="font-size:13px; color:var(--text-muted); font-weight:normal;">Bln Observasi</span>
            </div>
            <div class="card-sub">
                Evaluasi: <strong>{{ $periodeEvaluasi }} periode</strong> | Trx: <strong>{{ $totalTransactions }}</strong>
            </div>
        </div>
    </div>

    @if(count($peramalanData) > 0)
        <!-- TABEL PERBANDINGAN 9 KANDIDAT ALPHA -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <div>
                    <h3><i class="fas fa-chart-simple" style="color:var(--accent); margin-right:8px;"></i> Perbandingan Akurasi 9 Kandidat Alpha (&alpha; = 0.1 s.d. 0.9)</h3>
                    <p style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                        Evaluasi konstanta pemulusan pada data historis yang sama (Kriteria 1: MAD terkecil; Kriteria 2 / tie-breaker: MSE terkecil; tie-breaker 3: alpha terkecil).
                    </p>
                </div>
                <div>
                    @if($tier >= 3)
                        <span class="badge badge-success" style="font-size:12px; padding:5px 12px;">
                            <i class="fas fa-crown"></i> Rekomendasi Sistem: &alpha; = {{ number_format($bestAlpha, 1) }}
                        </span>
                    @else
                        <span class="badge badge-secondary" style="font-size:12px; padding:5px 12px;">
                            <i class="fas fa-clock"></i> Alpha Sementara: &alpha; = {{ number_format($bestAlpha, 1) }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:100px;">Alpha (&alpha;)</th>
                            <th style="text-align:right;">Ramalan Target (F<sub>t+1</sub>)</th>
                            <th style="text-align:right;">MAD (Unit)</th>
                            <th style="text-align:right;">MSE</th>
                            <th style="text-align:right;">MAPE (%)</th>
                            <th>Status Evaluasi</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allAlphaResults as $aKey => $c)
                            @php
                                $isBest = (abs((float)$c['alpha'] - $bestAlpha) < 0.001);
                                $isActive = (abs((float)$c['alpha'] - $alpha) < 0.001);
                            @endphp
                            <tr style="{{ $isBest ? 'background:rgba(34,197,94,0.06); font-weight:600;' : ($isActive ? 'background:rgba(29,111,164,0.06);' : '') }}">
                                <td>
                                    <span style="font-family:monospace; font-size:14px; font-weight:700; color:var(--text-primary);">&alpha; = {{ number_format($c['alpha'], 1) }}</span>
                                </td>
                                <td style="text-align:right; font-weight:700; color:var(--accent);">
                                    {{ number_format($c['next_forecast'], 2) }} {{ $selectedBarang->satuan }}
                                </td>
                                <td style="text-align:right; font-weight:{{ $isBest ? '800' : 'normal' }}; color:{{ $isBest ? 'var(--success)' : 'inherit' }};">
                                    {{ number_format($c['metrics']['mad'], 2) }}
                                </td>
                                <td style="text-align:right; color:var(--text-muted);">
                                    {{ number_format($c['metrics']['mse'], 2) }}
                                </td>
                                <td style="text-align:right; color:{{ $c['metrics']['is_mape_valid'] ? ($c['metrics']['mape'] <= 20 ? 'var(--success)' : 'var(--warning)') : 'var(--text-muted)' }};">
                                    {{ $c['metrics']['is_mape_valid'] ? number_format($c['metrics']['mape'], 2).'%' : 'N/A' }}
                                </td>
                                <td>
                                    @if($isBest)
                                        @if($tier >= 4)
                                            <span class="badge badge-success"><i class="fas fa-crown"></i> Rekomendasi Optimal</span>
                                        @elseif($tier === 3)
                                            <span class="badge badge-warning"><i class="fas fa-wand-magic-sparkles"></i> Rekomendasi Awal</span>
                                        @else
                                            <span class="badge badge-secondary"><i class="fas fa-clock"></i> Alpha Sementara</span>
                                        @endif
                                    @else
                                        <span class="badge badge-secondary" style="opacity:0.8;">Kandidat</span>
                                    @endif
                                    @if($isActive)
                                        <span class="badge badge-primary" style="margin-left:4px;"><i class="fas fa-check"></i> Aktif</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    @if($isActive && $mode === 'otomatis')
                                        <span style="font-size:12px; color:var(--success); font-weight:600;"><i class="fas fa-check-double"></i> Terpilih Otomatis</span>
                                    @elseif($isActive && $mode === 'manual')
                                        <span style="font-size:12px; color:var(--primary-light); font-weight:600;"><i class="fas fa-hand"></i> Pilihan Manual</span>
                                    @else
                                        <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarang->id, 'tahun' => $tahun, 'mode' => 'manual', 'alpha' => $c['alpha']]) }}" class="btn btn-secondary btn-sm" style="padding:4px 10px; font-size:11.5px;" title="Terapkan Alpha {{ number_format($c['alpha'], 1) }}">
                                            <i class="fas fa-arrow-right"></i> Terapkan
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- GRAFIK PERBANDINGAN AKTUAL VS PERAMALAN -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <h3><i class="fas fa-chart-area" style="color:var(--accent); margin-right:8px;"></i> Tren Permintaan Riil vs Peramalan SES ({{ $selectedBarang->nama_barang }})</h3>
                <span class="badge badge-primary">Tahun {{ $tahun }} (&alpha; = {{ number_format($alpha, 1) }} - {{ $mode === 'otomatis' ? ucfirst($sumberAlpha) : 'Manual' }})</span>
            </div>
            <div class="card-body">
                <div class="chart-wrapper" style="height:280px;">
                    <canvas id="sesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- TABEL DETAIL ITERASI SES -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <h3><i class="fas fa-table" style="color:var(--primary-light); margin-right:8px;"></i> Tabel Perhitungan Single Exponential Smoothing (SES)</h3>
                    <p style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                        Kalkulasi langkah per langkah berdasarkan &alpha; = {{ number_format($alpha, 1) }} ({{ $mode === 'otomatis' ? 'Mode Otomatis ('.ucfirst($sumberAlpha).')' : 'Mode Manual (Pilihan Pengguna)' }}).
                    </p>
                </div>
                <form action="{{ route('peramalan.store') }}" method="POST" style="margin:0;">
                    @csrf
                    <input type="hidden" name="barang_id" value="{{ $selectedBarang->id }}">
                    <input type="hidden" name="tahun" value="{{ $targetYear }}">
                    <input type="hidden" name="bulan" value="{{ $nextMonthNumber }}">
                    <input type="hidden" name="alpha" value="{{ $alpha }}">
                    <input type="hidden" name="permintaan_aktual" value="{{ $lastActual }}">
                    <input type="hidden" name="nilai_peramalan" value="{{ $nextForecast }}">
                    <input type="hidden" name="mad" value="{{ $metrics['mad'] }}">
                    <input type="hidden" name="mse" value="{{ $metrics['mse'] }}">
                    <input type="hidden" name="mape" value="{{ $metrics['mape'] }}">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="sumber_alpha" value="{{ $sumberAlpha }}">
                    <input type="hidden" name="bulan_observasi" value="{{ $bulanObservasi }}">
                    <input type="hidden" name="periode_evaluasi" value="{{ $periodeEvaluasi }}">
                    <input type="hidden" name="is_recommended" value="{{ abs($alpha - $bestAlpha) < 0.001 ? 1 : 0 }}">
                    <button type="submit" class="btn btn-success" style="box-shadow:0 4px 12px rgba(16,185,129,0.3);">
                        <i class="fas fa-floppy-disk"></i> Simpan Hasil Ramalan ({{ $nextMonthName }} {{ $targetYear }}: {{ number_format($nextForecast, 2) }} {{ $selectedBarang->satuan }})
                    </button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:60px;">Periode</th>
                            <th>Bulan</th>
                            <th style="text-align:right;">Permintaan Aktual (A<sub>t</sub>)</th>
                            <th style="text-align:right;">Peramalan SES (F<sub>t</sub>)</th>
                            <th style="text-align:right;">Error (e<sub>t</sub>)</th>
                            <th style="text-align:right;">|Error| (MAD)</th>
                            <th style="text-align:right;">Error<sup>2</sup> (MSE)</th>
                            <th style="text-align:right;">Persentase Error (APE)</th>
                            <th>Status Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($peramalanData as $p)
                        <tr>
                            <td style="color:var(--text-muted); font-family:monospace;">t = {{ $p['bulan'] }}</td>
                            <td style="font-weight:600;">{{ $p['nama_bulan'] }}</td>
                            <td style="text-align:right; font-weight:700;">{{ number_format($p['aktual']) }} {{ $selectedBarang->satuan }}</td>
                            <td style="text-align:right; font-weight:700; color:var(--accent);">{{ number_format($p['peramalan'], 2) }}</td>
                            <td style="text-align:right; color:var(--text-muted);">{{ number_format($p['error'], 2) }}</td>
                            <td style="text-align:right;">{{ number_format($p['abs_error'], 2) }}</td>
                            <td style="text-align:right; color:var(--text-muted);">{{ number_format($p['squared_error'], 2) }}</td>
                            <td style="text-align:right; font-weight:700;">
                                @if($p['ape'] !== null)
                                    <span style="color:{{ $p['ape'] > 50 ? 'var(--danger)' : ($p['ape'] > 20 ? 'var(--warning)' : 'var(--success)') }};">
                                        {{ number_format($p['ape'], 2) }}%
                                    </span>
                                @else
                                    <span style="color:var(--text-muted); font-size:12px;">— (Inisialisasi / 0)</span>
                                @endif
                            </td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> {{ $p['status'] }}</span></td>
                        </tr>
                        @endforeach

                        <!-- Baris Khusus Ramalan Periode Berikutnya -->
                        @if($nextMonthName)
                        <tr style="background:rgba(99, 102, 241, 0.08); font-weight:700; border-top:2px dashed var(--accent);">
                            <td style="color:var(--accent); font-family:monospace;">t = {{ $nextMonthNumber }}</td>
                            <td style="color:var(--accent);">
                                {{ $nextMonthName }} {{ $targetYear }}
                            </td>
                            <td style="text-align:right; color:var(--text-muted); font-weight:normal;">— <small style="display:block; font-size:11px;">(Periode Target)</small></td>
                            <td style="text-align:right; font-size:16px; color:var(--accent); font-weight:800;">
                                {{ number_format($nextForecast, 2) }} {{ $selectedBarang->satuan }}
                            </td>
                            <td style="text-align:right; color:var(--text-muted); font-weight:normal;">—</td>
                            <td style="text-align:right; color:var(--text-muted); font-weight:normal;">—</td>
                            <td style="text-align:right; color:var(--text-muted); font-weight:normal;">—</td>
                            <td style="text-align:right; color:var(--text-muted); font-weight:normal;">—</td>
                            <td>
                                <span class="badge badge-accent" style="box-shadow:0 2px 8px rgba(99,102,241,0.3);">
                                    <i class="fas fa-bullseye"></i> Target Ramalan (F<sub>t+1</sub>)
                                </span>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr style="background:rgba(255,255,255,0.02); font-weight:700;">
                            <td colspan="5" style="text-align:right; padding:14px;">RATA-RATA EVALUASI KESALAHAN (t = 2 s/d {{ count($peramalanData) }}):</td>
                            <td style="text-align:right; color:var(--primary-light);">MAD: {{ number_format($metrics['mad'], 2) }}</td>
                            <td style="text-align:right; color:var(--info);">MSE: {{ number_format($metrics['mse'], 2) }}</td>
                            <td style="text-align:right; color:var(--success);">
                                MAPE: {{ $metrics['is_mape_valid'] ? number_format($metrics['mape'], 2).'%' : 'N/A' }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TRANSPARANSI STATUS PERIODE (JANUARI - DESEMBER) -->
        @if(count($periodStatusList) > 0)
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title-bar">
                <h3><i class="fas fa-calendar-check" style="color:var(--info); margin-right:8px;"></i> Status & Kelengkapan Periode Permintaan Tahun {{ $tahun }}</h3>
            </div>
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:70px;">Bulan</th>
                            <th>Nama Periode</th>
                            <th>Permintaan Aktual Tercatat</th>
                            <th>Klasifikasi Periode</th>
                            <th>Keterangan Sistem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($periodStatusList as $ps)
                        <tr style="{{ ($ps['bulan'] === $nextMonthNumber && $targetYear === $tahun) ? 'background:rgba(99,102,241,0.06); font-weight:600;' : '' }}">
                            <td style="color:var(--text-muted); font-family:monospace;">{{ sprintf('%02d', $ps['bulan']) }}</td>
                            <td>{{ $ps['nama'] }} {{ $tahun }}</td>
                            <td>{{ $ps['aktual'] }}</td>
                            <td><span class="badge {{ $ps['badge'] }}">{{ $ps['kategori'] }}</span></td>
                            <td style="font-size:12.5px; color:var(--text-muted);">{{ $ps['desc'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    @else
        <div class="card" style="margin-bottom:24px; text-align:center; padding:40px 20px;">
            <div style="font-size:42px; color:var(--text-muted); margin-bottom:12px;"><i class="fas fa-inbox"></i></div>
            <h3 style="font-size:17px; font-weight:700; margin-bottom:6px;">Tidak Ada Transaksi Barang Keluar Riil</h3>
            <p style="font-size:13px; color:var(--text-muted); max-width:500px; margin:0 auto 18px;">
                Produk <strong>{{ $selectedBarang->nama_barang }}</strong> belum memiliki riwayat pengeluaran barang tercatat (berstatus confirmed) pada tahun <strong>{{ $tahun }}</strong>. Sistem tidak membuat data buatan sintetis.
            </p>
            <div>
                <a href="{{ route('barang-keluar.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Input Transaksi Barang Keluar
                </a>
            </div>
        </div>
    @endif
@else
    <div class="card" style="margin-bottom:24px; text-align:center; padding:45px 20px;">
        <i class="fas fa-boxes-stacked" style="font-size:42px; color:var(--text-muted); margin-bottom:14px; opacity:0.6;"></i>
        <h4 style="margin-bottom:8px; font-weight:700;">Tidak Ada Komoditas dengan Stok Aktif</h4>
        <p style="font-size:13px; color:var(--text-muted); max-width:480px; margin:0 auto;">
            Hanya barang dengan stok lebih dari 0 yang ditampilkan pada modul Peramalan SES. Silakan input penerimaan barang masuk atau sesuaikan stok barang terlebih dahulu.
        </p>
    </div>
@endif

<!-- HISTORI PERAMALAN TERSIMPAN -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-clock-rotate-left" style="color:var(--text-muted); margin-right:8px;"></i> Riwayat Peramalan Terverifikasi</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Komoditas Barang</th>
                    <th>Periode Target</th>
                    <th>Alpha (&alpha;)</th>
                    <th>Mode & Sumber</th>
                    <th style="text-align:right;">Permintaan Terakhir</th>
                    <th style="text-align:right;">Hasil Ramalan SES</th>
                    <th style="text-align:right;">MAD</th>
                    <th style="text-align:right;">MSE</th>
                    <th style="text-align:right;">MAPE</th>
                    <th>Keterangan / Status</th>
                    <th>Petugas</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($savedForecasts as $f)
                <tr>
                    <td style="font-weight:600;">
                        {{ $f->barang->nama_barang ?? '-' }}
                        <div style="font-size:11px; color:var(--text-muted);">{{ $f->barang->kode_barang ?? '' }}</div>
                    </td>
                    <td><strong>{{ $f->nama_bulan }} {{ $f->tahun }}</strong></td>
                    <td>
                        <span class="badge {{ str_contains($f->keterangan ?? '', 'Optimal') || str_contains($f->keterangan ?? '', 'Rekomendasi') ? 'badge-success' : 'badge-primary' }}">
                            &alpha; = {{ number_format((float)$f->alpha, 1) }}
                        </span>
                    </td>
                    <td>
                        <div style="font-size:12px;">
                            <span class="badge {{ $f->mode === 'otomatis' ? 'badge-success' : 'badge-info' }}" style="font-size:10.5px;">
                                {{ ucfirst($f->mode ?? 'otomatis') }}
                            </span>
                            <span style="font-size:11px; color:var(--text-muted); display:block; margin-top:2px;">
                                {{ ucfirst($f->sumber_alpha ?? 'optimasi') }}
                            </span>
                        </div>
                    </td>
                    <td style="text-align:right;">{{ number_format($f->permintaan_aktual) }} {{ $f->barang->satuan ?? '' }}</td>
                    <td style="text-align:right; font-weight:800; color:var(--accent);">
                        {{ number_format($f->nilai_peramalan, 2) }} {{ $f->barang->satuan ?? '' }}
                    </td>
                    <td style="text-align:right;">{{ number_format((float)$f->mad, 2) }}</td>
                    <td style="text-align:right; color:var(--text-muted);">{{ number_format((float)($f->mse ?? 0), 2) }}</td>
                    <td style="text-align:right; color:var(--success); font-weight:700;">
                        {{ $f->mape !== null ? number_format((float)$f->mape, 2).'%' : 'N/A' }}
                    </td>
                    <td style="font-size:12px; color:var(--text-light); max-width:240px;">
                        {{ $f->keterangan ?: 'Hasil peramalan SES' }}
                    </td>
                    <td style="font-size:12px; color:var(--text-muted);">{{ $f->pengguna->nama ?? '-' }}</td>
                    <td style="font-size:12px; color:var(--text-muted);">{{ $f->created_at->diffForHumans() }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" style="text-align:center; padding:30px; color:var(--text-muted);">
                        Belum ada hasil peramalan yang disimpan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function onModeChange(mode) {
        const alphaSelect = document.getElementById('alphaSelect');
        if (mode === 'otomatis') {
            if (alphaSelect) alphaSelect.disabled = true;
            document.getElementById('formParamSes').submit();
        } else {
            if (alphaSelect) alphaSelect.disabled = false;
        }
    }

    @if(isset($peramalanData) && count($peramalanData) > 0)
    const ctx = document.getElementById('sesChart').getContext('2d');
    const labels = {!! json_encode(array_column($peramalanData, 'nama_bulan')) !!};
    const actualData = {!! json_encode(array_column($peramalanData, 'aktual')) !!};
    const forecastData = {!! json_encode(array_column($peramalanData, 'peramalan')) !!};

    @if($nextMonthName)
        labels.push("{{ $nextMonthName }} (Target)");
        actualData.push(null);
        forecastData.push({{ $nextForecast }});
    @endif

    function getPeramalanChartOptions(theme) {
        const isLight = theme === 'light';
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: isLight ? '#334155' : '#94a3b8', font: { family: 'Inter', size: 12 } }
                }
            },
            scales: {
                x: {
                    grid: { color: isLight ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.05)' },
                    ticks: { color: '#64748b', font: { family: 'Inter' } }
                },
                y: {
                    grid: { color: isLight ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.05)' },
                    ticks: { color: '#64748b', font: { family: 'Inter' } }
                }
            }
        };
    }

    const currentAppTheme = document.documentElement.getAttribute('data-theme') || 'dark';
    const peramalanChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Permintaan Aktual (At)',
                    data: actualData,
                    borderColor: '#38bdf8',
                    backgroundColor: 'rgba(56,189,248,0.15)',
                    borderWidth: 2.5,
                    tension: 0.25,
                    pointRadius: 5,
                    pointBackgroundColor: '#38bdf8'
                },
                {
                    label: 'Peramalan SES (Ft)',
                    data: forecastData,
                    borderColor: '#00c2cb',
                    backgroundColor: 'rgba(0,194,203,0.1)',
                    borderDash: [5, 5],
                    borderWidth: 2.5,
                    tension: 0.25,
                    pointRadius: 5,
                    pointBackgroundColor: '#00c2cb'
                }
            ]
        },
        options: getPeramalanChartOptions(currentAppTheme)
    });

    window.addEventListener('themeChanged', function(e) {
        if (peramalanChart) {
            peramalanChart.options = getPeramalanChartOptions(e.detail.theme);
            peramalanChart.update();
        }
    });
    @endif
</script>
@endpush
