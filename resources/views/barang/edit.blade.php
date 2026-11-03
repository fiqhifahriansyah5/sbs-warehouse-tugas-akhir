@extends('layouts.app')

@section('title', 'Edit Barang')
@section('page-title', 'Edit Barang')
@section('breadcrumb', 'SBS Warehouse / Master Data / Data Barang / Edit')

@section('content')
<div style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Perbarui Data: {{ $barang->nama_barang }}</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Ubah rincian spesifikasi, stok minimal, atau harga produk</p>
        </div>
        <a href="{{ route('barang.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:28px;">
            <form action="{{ route('barang.update', $barang->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Kode Barang <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="kode_barang" value="{{ old('kode_barang', $barang->kode_barang) }}" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Kategori Jenis Barang <span style="color:var(--danger)">*</span></label>
                        <select name="jenis_barang_id" class="form-control" required>
                            @foreach($kategoriList as $k)
                                <option value="{{ $k->id }}" {{ old('jenis_barang_id', $barang->jenis_barang_id) == $k->id ? 'selected' : '' }}>
                                    {{ $k->nama_jenis }} ({{ $k->kode_jenis }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Nama Barang / Produk <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama_barang" value="{{ old('nama_barang', $barang->nama_barang) }}" class="form-control" required>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Satuan Komoditas <span style="color:var(--danger)">*</span></label>
                        <select name="satuan" class="form-control" required>
                            <option value="">-- Pilih Satuan --</option>
                            @php
                                $selectedSatuan = old('satuan', $barang->satuan);
                                $semuaSatuan = $daftarSatuan;
                                if ($selectedSatuan && !in_array($selectedSatuan, $semuaSatuan)) {
                                    $semuaSatuan[] = $selectedSatuan;
                                }
                            @endphp
                            @foreach($semuaSatuan as $sat)
                                <option value="{{ $sat }}" {{ $selectedSatuan === $sat ? 'selected' : '' }}>
                                    {{ $sat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Ukuran Kemasan</label>
                        <input type="text" name="kemasan" value="{{ old('kemasan', $barang->kemasan) }}" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>Lokasi Rak / Gudang</label>
                        <input type="text" name="lokasi_rak" value="{{ old('lokasi_rak', $barang->lokasi_rak) }}" class="form-control">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Stok Saat Ini <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="stok" value="{{ old('stok', $barang->stok) }}" min="0" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Stok Minimum Manual <span style="font-size:11px; font-weight:normal; color:var(--text-muted);">(Referensi Internal)</span></label>
                        <input type="number" name="stok_minimum" value="{{ old('stok_minimum', $barang->stok_minimum) }}" min="0" class="form-control" required>
                        <small style="font-size:11px; color:var(--text-muted); display:block; margin-top:4px;">
                            <i class="fas fa-info-circle" style="color:var(--accent);"></i> Referensi internal manual. Pengendalian operasional utama dihitung otomatis berbasis Safety Stock (SS) & ROP.
                        </small>
                    </div>

                    <div class="form-group">
                        <label>Lead Time Default (Hari) <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="lead_time" value="{{ old('lead_time', $barang->lead_time) }}" min="1" class="form-control" required>
                        <small style="font-size:11px; color:var(--text-muted); display:block; margin-top:4px;">
                            Estimasi waktu tunggu pengiriman dari supplier untuk perhitungan ROP.
                        </small>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Harga Beli Satuan (Rp) <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="harga_beli" value="{{ old('harga_beli', $barang->harga_beli) }}" min="0" step="500" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Harga Jual Satuan (Rp) <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="harga_jual" value="{{ old('harga_jual', $barang->harga_jual) }}" min="0" step="500" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Supplier Utama</label>
                    <select name="supplier_id" class="form-control">
                        <option value="">-- Pilih Supplier Rekanan --</option>
                        @foreach($supplierList as $s)
                            <option value="{{ $s->id }}" {{ (old('supplier_id', $currentSupplier?->id) == $s->id) ? 'selected' : '' }}>
                                {{ $s->nama_supplier }} ({{ $s->kode_supplier }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>Deskripsi & Keterangan</label>
                    <textarea name="deskripsi" rows="3" class="form-control">{{ old('deskripsi', $barang->deskripsi) }}</textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid var(--border);">
                    <a href="{{ route('barang.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
