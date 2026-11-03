@extends('layouts.app')

@section('title', 'Catat Barang Keluar')
@section('page-title', 'Pengeluaran Barang')
@section('breadcrumb', 'SBS Warehouse / Transaksi / Barang Keluar / Baru')

@section('content')
<div style="max-width:1100px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Formulir Pengeluaran / Distribusi Barang</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Catat nomor surat jalan pengiriman dan barang yang didistribusikan dari gudang</p>
        </div>
        <a href="{{ route('barang-keluar.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <form action="{{ route('barang-keluar.store') }}" method="POST" id="formBarangKeluar">
        @csrf

        <!-- HEADER TRANSAKSI -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title-bar">
                <h3><i class="fas fa-file-invoice" style="color:var(--warning); margin-right:8px;"></i> Informasi Dokumen Pengeluaran</h3>
            </div>
            <div class="card-body" style="padding:24px;">
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>No. Transaksi Keluar <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="no_transaksi" value="{{ old('no_transaksi', $noTransaksi) }}" class="form-control" readonly style="background:rgba(255,255,255,0.03); font-family:monospace; font-weight:700;">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Pengeluaran <span style="color:var(--danger)">*</span></label>
                        <input type="date" name="tanggal_keluar" value="{{ old('tanggal_keluar', date('Y-m-d')) }}" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Tujuan / Nama Pembeli / Distributor <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="tujuan" value="{{ old('tujuan') }}" placeholder="Contoh: Toko Herbal Sehat Yogyakarta" class="form-control" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 2fr; gap:20px; margin-top:12px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label>No. Surat Jalan Pengiriman</label>
                        <input type="text" name="no_surat_jalan" value="{{ old('no_surat_jalan') }}" placeholder="Contoh: DO-SBS-2024-001" class="form-control">
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label>Keterangan / Keperluan Distribusi</label>
                        <input type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Contoh: Pengiriman pesanan reguler via ekspedisi" class="form-control">
                    </div>
                </div>
            </div>
        </div>

        <!-- DETAIL ITEM BARANG -->
        <div class="card" style="margin-bottom:24px;">
            <div class="card-title-bar">
                <h3><i class="fas fa-boxes-stacked" style="color:var(--accent); margin-right:8px;"></i> Rincian Barang yang Dikeluarkan</h3>
                <button type="button" class="btn btn-primary btn-sm" onclick="addRow()">
                    <i class="fas fa-plus"></i> Tambah Baris Barang
                </button>
            </div>
            <div class="table-responsive">
                <table class="tbl" id="tableItems">
                    <thead>
                        <tr>
                            <th style="min-width:320px;">Pilih Produk Barang</th>
                            <th style="width:140px;">Jumlah Keluar</th>
                            <th style="width:180px;">Harga Jual Satuan (Rp)</th>
                            <th style="width:180px;">Subtotal (Rp)</th>
                            <th style="width:60px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="itemsContainer">
                        <tr class="item-row">
                            <td>
                                <select name="items[0][barang_id]" class="form-control item-select" required onchange="onBarangSelect(this, 0)">
                                    <option value="">-- Pilih Barang Tersedia --</option>
                                    @foreach($barangList as $b)
                                        <option value="{{ $b->id }}" data-harga="{{ $b->harga_jual }}" data-stok="{{ $b->stok }}" data-satuan="{{ $b->satuan }}">
                                            {{ $b->kode_barang }} - {{ $b->nama_barang }} (Tersedia: {{ $b->stok }} {{ $b->satuan }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" name="items[0][jumlah]" min="1" value="1" class="form-control item-qty" required oninput="calcRow(0)">
                            </td>
                            <td>
                                <input type="number" name="items[0][harga]" min="0" value="0" readonly class="form-control item-price" style="background:rgba(255,255,255,0.03);">
                            </td>
                            <td>
                                <input type="text" class="form-control item-subtotal" value="0" readonly style="background:rgba(255,255,255,0.03); font-weight:700; color:#93c5fd;">
                            </td>
                            <td style="text-align:center;">
                                <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)" title="Hapus Baris">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align:right; font-weight:700; font-size:14px; padding:16px;">TOTAL NILAI PENGELUARAN:</td>
                            <td style="padding:16px;">
                                <span id="grandTotal" style="font-size:18px; font-weight:800; color:#93c5fd; font-family:monospace;">Rp 0</span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:12px;">
            <a href="{{ route('barang-keluar.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" style="padding:12px 24px;">
                <i class="fas fa-check-double"></i> Simpan Transaksi & Kurangi Stok
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    let rowIndex = 1;
    const barangOptions = `
        <option value="">-- Pilih Barang Tersedia --</option>
        @foreach($barangList as $b)
            <option value="{{ $b->id }}" data-harga="{{ $b->harga_jual }}" data-stok="{{ $b->stok }}" data-satuan="{{ $b->satuan }}">
                {{ $b->kode_barang }} - {{ $b->nama_barang }} (Tersedia: {{ $b->stok }} {{ $b->satuan }})
            </option>
        @endforeach
    `;

    function addRow() {
        const tbody = document.getElementById('itemsContainer');
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td>
                <select name="items[${rowIndex}][barang_id]" class="form-control item-select" required onchange="onBarangSelect(this, ${rowIndex})">
                    ${barangOptions}
                </select>
            </td>
            <td>
                <input type="number" name="items[${rowIndex}][jumlah]" min="1" value="1" class="form-control item-qty" required oninput="calcRow(${rowIndex})">
            </td>
            <td>
                <input type="number" name="items[${rowIndex}][harga]" min="0" value="0" readonly class="form-control item-price" style="background:rgba(255,255,255,0.03);">
            </td>
            <td>
                <input type="text" class="form-control item-subtotal" value="0" readonly style="background:rgba(255,255,255,0.03); font-weight:700; color:#93c5fd;">
            </td>
            <td style="text-align:center;">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)" title="Hapus Baris">
                    <i class="fas fa-trash-can"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        rowIndex++;
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length <= 1) {
            alert('Minimal harus ada satu baris barang!');
            return;
        }
        btn.closest('tr').remove();
        calcGrandTotal();
    }

    function onBarangSelect(selectEl, idx) {
        const selected = selectEl.options[selectEl.selectedIndex];
        const harga = selected.getAttribute('data-harga') || 0;
        const stok = parseInt(selected.getAttribute('data-stok') || 0);
        const row = selectEl.closest('tr');
        const priceInput = row.querySelector('.item-price');
        const qtyInput = row.querySelector('.item-qty');
        
        priceInput.value = harga;
        qtyInput.max = stok;
        calcRowElement(row);
    }

    function calcRow(idx) {
        const rows = document.querySelectorAll('.item-row');
        rows.forEach(row => calcRowElement(row));
    }

    function calcRowElement(row) {
        const qtyInput = row.querySelector('.item-qty');
        const selectEl = row.querySelector('.item-select');
        const selected = selectEl.options[selectEl.selectedIndex];
        const maxStok = parseInt(selected ? selected.getAttribute('data-stok') : 999999);

        let qty = parseFloat(qtyInput.value) || 0;
        if (maxStok && qty > maxStok) {
            alert(`Jumlah keluar melebihi stok tersedia (${maxStok})!`);
            qty = maxStok;
            qtyInput.value = maxStok;
        }

        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const subtotal = qty * price;
        row.querySelector('.item-subtotal').value = 'Rp ' + subtotal.toLocaleString('id-ID');
        calcGrandTotal();
    }

    function calcGrandTotal() {
        let total = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            total += (qty * price);
        });
        document.getElementById('grandTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }
</script>
@endpush
