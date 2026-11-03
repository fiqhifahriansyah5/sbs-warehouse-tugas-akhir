@extends('layouts.app')

@section('title', 'Safety Stock & ROP')
@section('page-title', 'Pengendalian Persediaan')
@section('breadcrumb', 'SBS Warehouse / Pengendalian / Safety Stock & ROP')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Safety Stock & Titik Pemesanan Kembali (ROP)</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Kalkulasi tingkat persediaan pengaman dan waktu ideal pemesanan kembali untuk mencegah stockout</p>
    </div>
</div>

<!-- PARAMETER FORM -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h3><i class="fas fa-calculator" style="color:var(--primary-light); margin-right:8px;"></i> Kalkulator Parameter Pengendalian Persediaan</h3>
        @if($calculation)
        <span class="badge badge-info" style="font-size:12px; font-weight:600; padding:6px 12px;">
            <i class="fas fa-link" style="margin-right:6px;"></i> Terintegrasi Otomatis dengan Modul Peramalan SES
        </span>
        @endif
    </div>
    <div class="card-body" style="padding:24px;">
        @if(!$selectedBarang || !$calculation)
        <div style="text-align:center; padding:35px 20px;">
            <i class="fas fa-chart-line" style="font-size:42px; color:var(--text-muted); margin-bottom:14px; opacity:0.6;"></i>
            <h4 style="margin-bottom:8px; font-weight:700;">Belum Ada Komoditas dengan Hasil Peramalan SES Tersimpan</h4>
            <p style="font-size:13px; color:var(--text-muted); max-width:520px; margin:0 auto 18px auto; line-height:1.6;">
                Sesuai aturan sistem, modul Safety Stock & Reorder Point hanya menampilkan komoditas yang hasil peramalan SES-nya telah disimpan ke basis data. Silakan lakukan peramalan terlebih dahulu pada modul SES dan simpan hasilnya.
            </p>
            <a href="{{ route('peramalan.index') }}" class="btn btn-primary">
                <i class="fas fa-arrow-up-right-from-square"></i> Buka Modul Peramalan SES
            </a>
        </div>
        @else
        @if($calculation && !$calculation['ses_is_available'])
        <div style="background:rgba(239, 68, 68, 0.12); border:1px solid rgba(239, 68, 68, 0.35); border-radius:10px; padding:14px 18px; margin-bottom:20px; display:flex; align-items:center; gap:14px;">
            <i class="fas fa-triangle-exclamation" style="font-size:24px; color:#f87171;"></i>
            <div style="font-size:13px; color:#fca5a5; flex:1;">
                <strong style="color:#fff; font-size:14px;">Peringatan Integrasi SES:</strong> {{ $calculation['ses_source_desc'] }}.
                <br>
                Permintaan harian otomatis bernilai <strong>0</strong> karena ramalan SES belum tersimpan di database. Silakan simpan hasil peramalan pada menu 
                <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarang->id, 'tahun' => $calculation['tahun_target'], 'alpha' => $calculation['alpha_target']]) }}" style="color:#fff; text-decoration:underline; font-weight:700;">
                    Peramalan SES (Target {{ sprintf('%02d/%d', $calculation['bulan_target'], $calculation['tahun_target']) }}, &alpha;={{ $calculation['alpha_target'] }})
                </a> 
                atau input perkiraan permintaan harian secara manual sebelum melakukan perhitungan Safety Stock & ROP.
            </div>
        </div>
        @endif

        <form method="GET" action="{{ route('pengendalian-persediaan.index') }}" id="form_kalkulator">
            <input type="hidden" name="tahun" value="{{ $calculation['tahun_target'] ?? 2026 }}">
            <input type="hidden" name="bulan" value="{{ $calculation['bulan_target'] ?? 7 }}">
            <input type="hidden" name="mode_demand" id="mode_demand_input" value="{{ $calculation['mode_demand'] ?? 'otomatis' }}">

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; background:rgba(255,255,255,0.02); padding:12px 18px; border-radius:10px; border:1px solid var(--border); flex-wrap:wrap; gap:10px;">
                <div style="font-size:13px; color:var(--text-muted); display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
                    <span><i class="fas fa-box" style="color:var(--primary-light); margin-right:6px;"></i> Produk: <strong style="color:var(--text-primary);">{{ $selectedBarang->kode_barang }} &mdash; {{ $selectedBarang->nama_barang }}</strong></span>
                    <span><i class="fas fa-calendar-check" style="color:var(--accent); margin-right:6px;"></i> Periode Target SES: <strong style="color:var(--accent);">{{ $calculation['nama_bulan_target'] }} {{ $calculation['tahun_target'] }}</strong></span>
                </div>
                <div>
                    <a href="{{ route('peramalan.index', ['barang_id' => $selectedBarangId, 'tahun' => $calculation['tahun_target'] ?? 2026, 'alpha' => $calculation['alpha_target'] ?? 0.2]) }}" class="btn btn-outline-info btn-xs" style="text-decoration:none;">
                        <i class="fas fa-arrow-up-right-from-square"></i> Buka Modul Peramalan SES
                    </a>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1.8fr 1.6fr 1fr 1fr 1.2fr 1.1fr auto; gap:14px; align-items:start;">
                <!-- 1. Pilih Barang -->
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-weight:600;">Pilih Barang Gudang</label>
                    <select name="barang_id" class="form-control" onchange="window.location.href='{{ route('pengendalian-persediaan.index') }}?barang_id=' + this.value">
                        @forelse($barangList as $b)
                            <option value="{{ $b->id }}" {{ $selectedBarangId == $b->id ? 'selected' : '' }}>
                                {{ $b->kode_barang }} - {{ $b->nama_barang }} (Stok: {{ $b->stok }} {{ $b->satuan }})
                            </option>
                        @empty
                            <option value="">Belum ada barang dengan ramalan SES tersimpan</option>
                        @endforelse
                    </select>
                    <small style="display:block; font-size:11px; color:var(--text-muted); margin-top:4px;">
                        Hanya produk dengan hasil SES tersimpan
                    </small>
                </div>

                <!-- 2. Konfigurasi Alpha (SES) -->
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-weight:600; color:var(--accent);">
                        <i class="fas fa-sliders" style="margin-right:4px;"></i> Konfigurasi Alpha (&alpha;)
                    </label>
                    <select name="alpha" class="form-control" onchange="document.getElementById('mode_demand_input').value='otomatis'; document.getElementById('permintaan_harian_input').value=''; this.form.submit();" style="border-color:rgba(99,102,241,0.5); background:rgba(99,102,241,0.06); font-weight:600;">
                        @foreach($calculation['available_alphas'] as $item)
                            <option value="{{ $item['formatted'] }}" {{ abs($calculation['alpha_target'] - $item['value']) < 0.001 ? 'selected' : '' }}>
                                {{ $item['label'] }}
                            </option>
                        @endforeach
                    </select>
                    <small style="display:block; font-size:11px; color:var(--text-muted); margin-top:4px;">
                        Pilih parameter peramalan SES
                    </small>
                </div>

                <!-- 3. Service Level -->
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-weight:600;">Service Level</label>
                    <select name="service_level" class="form-control" onchange="this.form.submit()">
                        <option value="90" {{ ($calculation['service_level'] ?? 95) == 90 ? 'selected' : '' }}>90% (Z=1.28)</option>
                        <option value="95" {{ ($calculation['service_level'] ?? 95) == 95 ? 'selected' : '' }}>95% (Z=1.65)</option>
                        <option value="97.5" {{ ($calculation['service_level'] ?? 95) == 97.5 ? 'selected' : '' }}>97.5% (Z=1.96)</option>
                        <option value="99" {{ ($calculation['service_level'] ?? 95) == 99 ? 'selected' : '' }}>99% (Z=2.33)</option>
                    </select>
                    <small style="display:block; font-size:11px; color:var(--text-muted); margin-top:4px;">
                        Faktor pengali Z
                    </small>
                </div>

                <!-- 4. Lead Time -->
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-weight:600;">Lead Time (L)</label>
                    <div style="position:relative;">
                        <input type="number" name="lead_time" value="{{ $calculation['lead_time'] ?? 10 }}" min="1" class="form-control" style="padding-right:45px;">
                        <span style="position:absolute; right:12px; top:11px; font-size:12px; color:var(--text-muted);">Hari</span>
                    </div>
                    <small style="display:block; font-size:11px; color:var(--text-muted); margin-top:4px;">
                        Waktu tunggu supplier
                    </small>
                </div>

                <!-- 5. Permintaan Harian (d) -->
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-weight:600; display:flex; justify-content:space-between;">
                        <span>Permintaan (d)</span>
                        <a href="javascript:void(0)" onclick="document.getElementById('mode_demand_input').value='otomatis'; document.getElementById('permintaan_harian_input').value=''; document.getElementById('form_kalkulator').submit();" style="color:var(--primary-light); font-size:11px; text-decoration:none;" title="Gunakan nilai SES otomatis">
                            <i class="fas fa-rotate"></i> Reset
                        </a>
                    </label>
                    <div style="position:relative;">
                        <input type="number" step="0.00001" name="permintaan_harian" id="permintaan_harian_input" value="{{ $calculation['permintaan_harian'] }}" oninput="document.getElementById('mode_demand_input').value='manual'" min="0.00001" class="form-control" style="padding-right:45px;">
                        <span style="position:absolute; right:10px; top:11px; font-size:11px; color:var(--text-muted);">/hari</span>
                    </div>
                    <small style="display:block; font-size:11px; color:var(--primary-light); margin-top:4px; line-height:1.2;">
                        F<sub>t+1</sub>/30 = {{ $calculation['auto_daily_demand'] }}
                    </small>
                </div>

                <!-- 6. Standar Deviasi -->
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-weight:600; display:flex; justify-content:space-between;">
                        <span>Std Dev (&sigma;<sub>d</sub>)</span>
                        <a href="javascript:void(0)" onclick="document.getElementById('standar_deviasi_input').value='{{ $calculation['auto_std_dev'] }}'" style="color:var(--accent); font-size:11px; text-decoration:none;" title="Gunakan nilai aktual otomatis">
                            <i class="fas fa-rotate"></i> Reset
                        </a>
                    </label>
                    <input type="number" step="0.01" name="standar_deviasi" id="standar_deviasi_input" value="{{ $calculation['standar_deviasi'] }}" min="0.01" class="form-control">
                    <small style="display:block; font-size:11px; color:var(--text-muted); margin-top:4px; line-height:1.2;">
                        Aktual: {{ $calculation['auto_std_dev'] }}
                    </small>
                </div>

                <!-- 7. Tombol Hitung Ulang -->
                <div style="display:flex; align-items:flex-end;">
                    <button type="submit" class="btn btn-primary" style="height:42px; margin-top:24px; white-space:nowrap;">
                        <i class="fas fa-arrows-rotate"></i> Hitung
                    </button>
                </div>
            </div>
        </form>
        @endif
    </div>
</div>

@if($calculation && $selectedBarang)
<!-- HASIL PERHITUNGAN PARAMETER -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom:24px;">
    <!-- 1. Ramalan Bulanan SES -->
    <div class="stat-card" style="border-left:4px solid var(--accent); background:rgba(99,102,241,0.04);">
        <div class="card-header">
            <span class="card-label">Ramalan Bulanan (F<sub>t+1</sub>)</span>
            <div class="card-icon" style="color:var(--accent);"><i class="fas fa-chart-line"></i></div>
        </div>
        <div class="card-value" style="color:var(--accent);">
            {{ number_format($calculation['ses_monthly_forecast'], 2) }}
            <span style="font-size:14px; color:var(--text-muted); font-weight:500;">{{ $selectedBarang->satuan }}/bulan</span>
        </div>
        <div class="card-sub">
            Target: {{ $calculation['nama_bulan_target'] }} {{ $calculation['tahun_target'] }} (&alpha; = {{ number_format($calculation['alpha_target'], 2) }})
        </div>
    </div>

    <!-- 2. Permintaan Harian -->
    <div class="stat-card" style="border-left:4px solid var(--info); background:rgba(14,165,233,0.04);">
        <div class="card-header">
            <span class="card-label">Permintaan Harian (d)</span>
            <div class="card-icon" style="color:var(--info);"><i class="fas fa-calendar-day"></i></div>
        </div>
        <div class="card-value" style="color:var(--info);">
            {{ number_format($calculation['permintaan_harian'], 5) }}
            <span style="font-size:14px; color:var(--text-muted); font-weight:500;">{{ $selectedBarang->satuan }}/hari</span>
        </div>
        <div class="card-sub">
            Laju konsumsi: F<sub>t+1</sub> / 30 hari kalender
        </div>
    </div>

    <!-- 3. Safety Stock -->
    <div class="stat-card stat-primary">
        <div class="card-header">
            <span class="card-label">Safety Stock (SS)</span>
            <div class="card-icon"><i class="fas fa-shield-halved"></i></div>
        </div>
        <div class="card-value" style="color:var(--primary-light);">
            {{ number_format($calculation['safety_stock']) }} 
            <span style="font-size:15px; color:var(--text-muted); font-weight:500;">{{ $selectedBarang->satuan }}</span>
        </div>
        <div class="card-sub">
            &lceil; Z &times; &sigma;<sub>d</sub> &times; &radic;L &rceil; &mdash; Pembulatan ke atas (raw: {{ $calculation['safety_stock_raw'] }})
        </div>
    </div>

    <!-- 4. Reorder Point -->
    <div class="stat-card stat-accent">
        <div class="card-header">
            <span class="card-label">Reorder Point (ROP)</span>
            <div class="card-icon"><i class="fas fa-rotate-right"></i></div>
        </div>
        <div class="card-value" style="color:var(--accent);">
            {{ number_format($calculation['reorder_point']) }} 
            <span style="font-size:15px; color:var(--text-muted); font-weight:500;">{{ $selectedBarang->satuan }}</span>
        </div>
        <div class="card-sub">
            &lceil; (d &times; L) + SS &rceil; &mdash; Pembulatan ke atas (raw: {{ $calculation['reorder_point_raw'] }})
        </div>
    </div>

    <!-- 5. Stok Saat Ini -->
    <div class="stat-card stat-info">
        <div class="card-header">
            <span class="card-label">Stok Fisik Saat Ini</span>
            <div class="card-icon"><i class="fas fa-cubes"></i></div>
        </div>
        <div class="card-value">
            {{ number_format($calculation['current_stock']) }} 
            <span style="font-size:15px; color:var(--text-muted); font-weight:500;">{{ $selectedBarang->satuan }}</span>
        </div>
        <div class="card-sub">Gudang CV SBS &mdash; {{ $selectedBarang->nama_barang }}</div>
    </div>

    <!-- 6. Status Evaluasi Berdasarkan Aturan 4 Tingkat -->
    <div class="stat-card {{ in_array($calculation['status_stok'], ['habis', 'kritis']) ? 'stat-danger' : (in_array($calculation['status_stok'], ['menipis', 'warning']) ? 'stat-warning' : 'stat-success') }}">
        <div class="card-header">
            <span class="card-label">Kondisi Persediaan</span>
            <div class="card-icon">
                @if($calculation['status_stok'] === 'habis')
                    <i class="fas fa-ban"></i>
                @elseif($calculation['status_stok'] === 'kritis')
                    <i class="fas fa-circle-exclamation"></i>
                @elseif(in_array($calculation['status_stok'], ['menipis', 'warning']))
                    <i class="fas fa-triangle-exclamation"></i>
                @else
                    <i class="fas fa-circle-check"></i>
                @endif
            </div>
        </div>
        <div class="card-value" style="font-size:24px;">
            @if($calculation['status_stok'] === 'habis')
                HABIS
            @elseif($calculation['status_stok'] === 'kritis')
                KRITIS
            @elseif(in_array($calculation['status_stok'], ['menipis', 'warning']))
                MENIPIS
            @else
                AMAN
            @endif
        </div>
        <div class="card-sub">
            @if($calculation['status_stok'] === 'habis')
                Stok = 0 &mdash; Barang tidak tersedia! Segera lakukan pengadaan darurat.
            @elseif($calculation['status_stok'] === 'kritis')
                0 &lt; Stok &le; Safety Stock ({{ $calculation['safety_stock'] }} {{ $selectedBarang->satuan }}) &mdash; Segera terbitkan Purchase Order!
            @elseif(in_array($calculation['status_stok'], ['menipis', 'warning']))
                Safety Stock &lt; Stok &le; ROP ({{ $calculation['reorder_point'] }} {{ $selectedBarang->satuan }}) &mdash; Waktunya lakukan pemesanan ulang.
            @else
                Stok &gt; ROP ({{ $calculation['reorder_point'] }} {{ $selectedBarang->satuan }}) &mdash; Stok persediaan mencukupi operasional.
            @endif
        </div>
    </div>
</div>

<!-- PANEL PENJELASAN & ACTION SIMPAN -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h3><i class="fas fa-info-circle" style="color:var(--accent); margin-right:8px;"></i> Transparansi Rumus & Integrasi SES</h3>
            <p style="font-size:12.5px; color:var(--text-muted); margin-top:2px;">
                Permintaan harian diturunkan langsung dari SES; standar deviasi dihitung dari variansi aktual; hasil akhir dibulatkan ke atas untuk satuan fisik utuh.
            </p>
        </div>
        <form action="{{ route('pengendalian-persediaan.store') }}" method="POST" style="margin:0;">
            @csrf
            <input type="hidden" name="barang_id" value="{{ $selectedBarang->id }}">
            <input type="hidden" name="tahun" value="{{ $calculation['tahun_target'] }}">
            <input type="hidden" name="bulan" value="{{ $calculation['bulan_target'] }}">
            <input type="hidden" name="alpha" value="{{ $calculation['alpha_target'] }}">
            <input type="hidden" name="service_level" value="{{ $calculation['service_level'] }}">
            <input type="hidden" name="z_score" value="{{ $calculation['z_score'] }}">
            <input type="hidden" name="lead_time" value="{{ $calculation['lead_time'] }}">
            <input type="hidden" name="permintaan_harian" value="{{ $calculation['permintaan_harian'] }}">
            <input type="hidden" name="standar_deviasi" value="{{ $calculation['standar_deviasi'] }}">
            <input type="hidden" name="safety_stock" value="{{ $calculation['safety_stock'] }}">
            <input type="hidden" name="reorder_point" value="{{ $calculation['reorder_point'] }}">
            <input type="hidden" name="stok_saat_ini" value="{{ $calculation['current_stock'] }}">
            <input type="hidden" name="status_stok" value="{{ $calculation['status_stok'] }}">
            @if(!$calculation['ses_is_available'] && $calculation['permintaan_harian'] <= 0)
            <button type="button" class="btn btn-secondary" disabled style="opacity:0.6; cursor:not-allowed;" title="Penyimpanan dinonaktifkan: Permintaan harian masih 0 botol akibat ketiadaan ramalan SES tersimpan">
                <i class="fas fa-ban"></i> Simpan Dinonaktifkan (SES Belum Tersimpan)
            </button>
            @else
            <button type="submit" class="btn btn-success" style="box-shadow:0 4px 12px rgba(16,185,129,0.3);">
                <i class="fas fa-floppy-disk"></i> Simpan Parameter Pengendalian Ini
            </button>
            @endif
        </form>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px;">
            <!-- Box 1: Integrasi SES & Std Deviasi -->
            <div style="background:rgba(255,255,255,0.02); padding:18px; border-radius:12px; border:1px solid var(--border);">
                <div style="font-weight:700; color:var(--info); margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                    <i class="fas fa-link"></i> 1. Integrasi SES & &sigma;<sub>d</sub> Historis
                </div>
                <div style="font-family:monospace; font-size:13px; background:rgba(0,0,0,0.3); padding:10px; border-radius:8px; margin-bottom:10px;">
                    d = F<sub>t+1</sub> / 30 hari = {{ $calculation['permintaan_harian'] }}
                </div>
                <p style="font-size:12.5px; color:var(--text-muted); line-height:1.6; margin:0;">
                    Ramalan SES periode berikutnya (F<sub>t+1</sub>) untuk produk ini adalah <strong>{{ $calculation['ses_monthly_forecast'] }} {{ $selectedBarang->satuan }}</strong>. 
                    Maka laju permintaan harian (d) = {{ $calculation['ses_monthly_forecast'] }} / 30 = <strong>{{ $calculation['permintaan_harian'] }} {{ $selectedBarang->satuan }}/hari</strong>. 
                    Standar deviasi harian (&sigma;<sub>d</sub> = <strong>{{ $calculation['standar_deviasi'] }}</strong>) dihitung otomatis dari riwayat transaksi riil barang keluar.
                </p>
            </div>

            <!-- Box 2: Safety Stock -->
            <div style="background:rgba(255,255,255,0.02); padding:18px; border-radius:12px; border:1px solid var(--border);">
                <div style="font-weight:700; color:var(--primary-light); margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                    <i class="fas fa-shield-halved"></i> 2. Formula Safety Stock (SS)
                </div>
                <div style="font-family:monospace; font-size:13px; background:rgba(0,0,0,0.3); padding:10px; border-radius:8px; margin-bottom:10px;">
                    SS = &lceil; Z &times; &sigma;<sub>d</sub> &times; &radic;L &rceil;
                </div>
                <p style="font-size:12.5px; color:var(--text-muted); line-height:1.6; margin:0;">
                    SS = &lceil; {{ $calculation['z_score'] }} &times; {{ $calculation['standar_deviasi'] }} &times; &radic;{{ $calculation['lead_time'] }} &rceil; = &lceil; {{ $calculation['safety_stock_raw'] }} &rceil; = <strong>{{ $calculation['safety_stock'] }} {{ $selectedBarang->satuan }} utuh</strong>.
                    Hasil perhitungan dibulatkan ke atas ke bilangan bulat terdekat untuk menjamin stok pengaman fisik barang utuh selalu mencukupi.
                </p>
            </div>

            <!-- Box 3: Reorder Point -->
            <div style="background:rgba(255,255,255,0.02); padding:18px; border-radius:12px; border:1px solid var(--border);">
                <div style="font-weight:700; color:var(--accent); margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                    <i class="fas fa-rotate-right"></i> 3. Formula Reorder Point (ROP)
                </div>
                <div style="font-family:monospace; font-size:13px; background:rgba(0,0,0,0.3); padding:10px; border-radius:8px; margin-bottom:10px;">
                    ROP = &lceil; (d &times; L) + SS &rceil;
                </div>
                <p style="font-size:12.5px; color:var(--text-muted); line-height:1.6; margin:0;">
                    ROP = &lceil; ({{ $calculation['permintaan_harian'] }} &times; {{ $calculation['lead_time'] }}) + {{ $calculation['safety_stock'] }} &rceil; = &lceil; {{ $calculation['lead_time_demand'] }} + {{ $calculation['safety_stock'] }} &rceil; = <strong>{{ $calculation['reorder_point'] }} {{ $selectedBarang->satuan }} utuh</strong>.
                    Begitu stok fisik menyentuh nilai ini, sistem menandai waktu ideal menerbitkan pemesanan ulang ke supplier.
                </p>
            </div>
        </div>
    </div>
</div>
@endif

<!-- HISTORI PERHITUNGAN PENGENDALIAN -->
<div class="card">
    <div class="card-title-bar">
        <h3><i class="fas fa-list-check" style="color:var(--text-muted); margin-right:8px;"></i> Riwayat Evaluasi Pengendalian Persediaan</h3>
    </div>
    <div class="table-responsive">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Komoditas Barang</th>
                    <th>Periode Target</th>
                    <th>Service Level</th>
                    <th>Lead Time</th>
                    <th>Permintaan (d)</th>
                    <th>Std Dev (&sigma;<sub>d</sub>)</th>
                    <th style="text-align:right;">Safety Stock</th>
                    <th style="text-align:right;">Reorder Point</th>
                    <th style="text-align:right;">Stok Fisik</th>
                    <th>Status</th>
                    <th>Audit & Keterangan SES</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($historyList as $h)
                <tr>
                    <td style="font-weight:600;">
                        {{ $h->barang->nama_barang ?? '-' }}
                        <div style="font-size:11px; color:var(--text-muted);">{{ $h->barang->kode_barang ?? '' }}</div>
                    </td>
                    <td>
                        <span class="badge badge-accent" style="font-family:monospace; font-size:11.5px;">
                            {{ sprintf('%02d/%d', $h->bulan, $h->tahun) }}
                        </span>
                    </td>
                    <td>{{ $h->service_level }}% <span style="font-size:11px; color:var(--text-muted);">(Z={{ $h->z_score }})</span></td>
                    <td>{{ $h->lead_time }} hari</td>
                    <td>
                        <strong>{{ $h->permintaan_harian }}</strong> /hari
                    </td>
                    <td>
                        <strong>{{ $h->standar_deviasi }}</strong>
                    </td>
                    <td style="text-align:right; font-weight:700; color:var(--primary-light);">
                        {{ number_format($h->safety_stock) }} {{ $h->barang->satuan ?? 'botol' }}
                    </td>
                    <td style="text-align:right; font-weight:700; color:var(--accent);">
                        {{ number_format($h->reorder_point) }} {{ $h->barang->satuan ?? 'botol' }}
                    </td>
                    <td style="text-align:right; font-weight:700;">
                        {{ number_format($h->stok_saat_ini) }} {{ $h->barang->satuan ?? 'botol' }}
                    </td>
                    <td>
                        @if($h->status_stok === 'habis')
                            <span class="badge badge-danger" style="background:rgba(239,68,68,0.25); color:#f87171;"><i class="fas fa-ban"></i> Habis</span>
                        @elseif($h->status_stok === 'kritis')
                            <span class="badge badge-danger"><i class="fas fa-circle-exclamation"></i> Kritis</span>
                        @elseif(in_array($h->status_stok, ['menipis', 'warning']))
                            <span class="badge badge-warning"><i class="fas fa-triangle-exclamation"></i> Menipis</span>
                        @else
                            <span class="badge badge-success"><i class="fas fa-check"></i> Aman</span>
                        @endif
                    </td>
                    <td style="font-size:11.5px; color:var(--text-muted); max-width:260px;">
                        {{ $h->keterangan ?? '-' }}
                    </td>
                    <td style="font-size:12px; color:var(--text-muted);">{{ $h->created_at->diffForHumans() }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" style="text-align:center; padding:30px; color:var(--text-muted);">
                        Belum ada parameter pengendalian tersimpan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($historyList->hasPages())
    <div class="pagination-bar">
        <div>{{ $historyList->links() }}</div>
    </div>
    @endif
</div>
@endsection
