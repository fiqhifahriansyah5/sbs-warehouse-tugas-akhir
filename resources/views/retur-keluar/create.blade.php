@extends('layouts.app')

@section('title', 'Tambah Retur Keluar')
@section('page-title', 'Retur Keluar')
@section('breadcrumb', 'SBS Warehouse / Retur Keluar / Tambah')

@section('content')
<div style="max-width:1000px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Formulir Tambah Retur Keluar</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Pengembalian barang dari gudang kepada supplier (stok master barang akan berkurang)</p>
        </div>
        <a href="{{ route('retur-keluar.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger" style="margin-bottom:20px; background:rgba(239,68,68,0.15); border:1px solid #ef4444; color:#fca5a5; padding:12px 16px; border-radius:8px;">
            <i class="fas fa-circle-exclamation" style="margin-right:8px;"></i> {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:20px; background:rgba(239,68,68,0.15); border:1px solid #ef4444; color:#fca5a5; padding:12px 16px; border-radius:8px;">
            <div style="font-weight:700; margin-bottom:6px;"><i class="fas fa-triangle-exclamation"></i> Terjadi kesalahan validasi:</div>
            <ul style="margin:0; padding-left:20px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('retur-keluar.store') }}" method="POST" id="formReturKeluar" onsubmit="handleSubmit(this)">
        @csrf
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title-bar">
                <h3><i class="fas fa-file-pen" style="color:#f87171; margin-right:8px;"></i> Informasi Retur Keluar (ke Supplier)</h3>
            </div>
            <div class="card-body" style="padding:24px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div class="form-group">
                    <label>No. Transaksi Retur</label>
                    <input type="text" name="no_transaksi" value="{{ old('no_transaksi', $noTransaksi) }}" class="form-control" readonly style="font-weight:700; color:var(--accent);">
                </div>

                <div class="form-group">
                    <label>Tanggal Retur <span style="color:var(--danger);">*</span></label>
                    <input type="date" name="tanggal_retur" value="{{ old('tanggal_retur', now()->toDateString()) }}" class="form-control" required>
                    @error('tanggal_retur')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Supplier Tujuan <span style="color:var(--danger);">*</span></label>
                    <select name="supplier_id" id="supplier_id" class="form-control" required onchange="onSupplierChange(this.value)">
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($supplierList as $s)
                            <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->nama_supplier }} ({{ $s->kode_supplier }})
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Transaksi Barang Masuk Asal <span style="color:var(--danger);">*</span></label>
                    <select name="barang_masuk_id" id="barang_masuk_id" class="form-control" required onchange="onBarangMasukChange(this.value)" disabled>
                        <option value="">-- Pilih Supplier Dahulu --</option>
                    </select>
                    @error('barang_masuk_id')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                    <div id="loadingTransaksi" style="display:none; font-size:12px; color:var(--accent); margin-top:4px;">
                        <i class="fas fa-spinner fa-spin"></i> Memuat transaksi penerimaan...
                    </div>
                </div>

                <div class="form-group">
                    <label>Alasan Retur Keluar <span style="color:var(--danger);">*</span></label>
                    <input type="text" name="alasan" value="{{ old('alasan') }}" class="form-control" placeholder="Contoh: Barang rusak saat diterima, tidak sesuai spesifikasi..." required>
                    @error('alasan')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>No. Referensi (Surat Jalan Retur / Nota)</label>
                    <input type="text" name="no_referensi" value="{{ old('no_referensi') }}" class="form-control" placeholder="Opsional (contoh: SJR-001)...">
                </div>

                <div class="form-group" style="grid-column:1/-1;">
                    <label>Keterangan Tambahan</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan opsional...">{{ old('keterangan') }}</textarea>
                </div>
            </div>
        </div>

        <!-- DAFTAR ITEM DARI TRANSAKSI ASAL -->
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center;">
                <h3><i class="fas fa-boxes-stacked" style="color:var(--accent); margin-right:8px;"></i> Daftar Barang Penerimaan yang Dapat Diretur</h3>
                <span id="itemCountBadge" class="badge" style="background:rgba(255,255,255,0.08); font-size:12px; padding:4px 10px; border-radius:12px;">0 barang terpilih</span>
            </div>
            <div class="card-body" style="padding:0;">
                <div id="placeholderItems" style="padding:40px; text-align:center; color:var(--text-muted);">
                    <i class="fas fa-dolly fa-2x" style="margin-bottom:12px; opacity:0.5;"></i>
                    <p>Silakan pilih <strong>Supplier</strong> dan <strong>Transaksi Penerimaan Asal</strong> di atas untuk memuat daftar barang.</p>
                </div>

                <div class="table-responsive" id="tableContainer" style="display:none;">
                    <table class="tbl" id="tabelItems">
                        <thead>
                            <tr style="background:rgba(255,255,255,0.02);">
                                <th style="width:40px; text-align:center;">Pilih</th>
                                <th>Barang</th>
                                <th style="text-align:right;">Diterima</th>
                                <th style="text-align:right;">Sudah Diretur</th>
                                <th style="text-align:right;">Sisa Retur</th>
                                <th style="text-align:right;">Stok Gudang</th>
                                <th style="width:140px; text-align:right;">Jumlah Retur</th>
                                <th style="text-align:right;">Harga Satuan</th>
                                <th style="text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="itemBody">
                            <!-- Diisi via JavaScript berdasarkan transaksi terpilih -->
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:700; background:rgba(255,255,255,0.04);">
                                <td colspan="6" style="text-align:right;">Total Nilai Retur Keluar:</td>
                                <td id="totalUnitCell" style="text-align:right; color:var(--accent);">0 Unit</td>
                                <td></td>
                                <td id="totalNominalCell" style="text-align:right; color:#fca5a5;">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:12px; justify-content:flex-end;">
            <a href="{{ route('retur-keluar.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" id="btnSubmit" class="btn btn-danger" style="background:#dc2626;" disabled>
                <i class="fas fa-paper-plane"></i> Konfirmasi & Simpan Retur Keluar
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
let availableItems = [];

function onSupplierChange(supplierId) {
    const selectBm = document.getElementById('barang_masuk_id');
    const loading = document.getElementById('loadingTransaksi');
    const tableContainer = document.getElementById('tableContainer');
    const placeholder = document.getElementById('placeholderItems');
    const btnSubmit = document.getElementById('btnSubmit');

    selectBm.innerHTML = '<option value="">-- Pilih Transaksi Barang Masuk --</option>';
    selectBm.disabled = true;
    tableContainer.style.display = 'none';
    placeholder.style.display = 'block';
    placeholder.innerHTML = '<i class="fas fa-dolly fa-2x" style="margin-bottom:12px; opacity:0.5;"></i><p>Pilih transaksi barang masuk asal untuk menampilkan barang.</p>';
    btnSubmit.disabled = true;
    availableItems = [];

    if (!supplierId) {
        selectBm.innerHTML = '<option value="">-- Pilih Supplier Dahulu --</option>';
        return;
    }

    loading.style.display = 'block';

    fetch(`{{ url('retur-keluar/barang-masuk-by-supplier') }}/${supplierId}`)
        .then(res => res.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data || data.length === 0) {
                selectBm.innerHTML = '<option value="">(Tidak ada transaksi masuk yang terkonfirmasi)</option>';
                placeholder.innerHTML = '<p style="color:#fca5a5;"><i class="fas fa-circle-info"></i> Belum ada transaksi penerimaan barang masuk dari supplier ini.</p>';
                return;
            }

            selectBm.innerHTML = '<option value="">-- Pilih Transaksi Barang Masuk Asal --</option>';
            data.forEach(bm => {
                const opt = document.createElement('option');
                opt.value = bm.id;
                opt.textContent = `${bm.no_transaksi} (${bm.tanggal_masuk}) - Surat Jalan: ${bm.no_surat_jalan}`;
                selectBm.appendChild(opt);
            });
            selectBm.disabled = false;
        })
        .catch(err => {
            loading.style.display = 'none';
            alert('Gagal memuat transaksi barang masuk: ' + err.message);
        });
}

function onBarangMasukChange(barangMasukId) {
    const tableContainer = document.getElementById('tableContainer');
    const placeholder = document.getElementById('placeholderItems');
    const itemBody = document.getElementById('itemBody');
    const btnSubmit = document.getElementById('btnSubmit');

    if (!barangMasukId) {
        tableContainer.style.display = 'none';
        placeholder.style.display = 'block';
        btnSubmit.disabled = true;
        availableItems = [];
        return;
    }

    placeholder.style.display = 'block';
    placeholder.innerHTML = '<i class="fas fa-spinner fa-spin fa-2x"></i><p>Memuat daftar barang transaksi...</p>';
    tableContainer.style.display = 'none';

    fetch(`{{ url('retur-keluar/barang-masuk-detail') }}/${barangMasukId}`)
        .then(res => res.json())
        .then(resData => {
            availableItems = resData.items || [];
            if (availableItems.length === 0) {
                placeholder.innerHTML = '<p style="color:#fca5a5;">Tidak ada item dalam transaksi ini.</p>';
                btnSubmit.disabled = true;
                return;
            }

            placeholder.style.display = 'none';
            tableContainer.style.display = 'block';
            renderItemsTable();
        })
        .catch(err => {
            placeholder.innerHTML = '<p style="color:#fca5a5;">Gagal memuat detail barang.</p>';
            alert('Error: ' + err.message);
        });
}

function renderItemsTable() {
    const tbody = document.getElementById('itemBody');
    tbody.innerHTML = '';

    availableItems.forEach((item, idx) => {
        const maxBisaRetur = Math.min(item.sisa_retur, item.stok_gudang);
        const disabledAttr = maxBisaRetur <= 0 ? 'disabled' : '';

        const tr = document.createElement('tr');
        tr.id = `row-${idx}`;
        tr.innerHTML = `
            <td style="text-align:center;">
                <input type="checkbox" id="check-${idx}" onchange="toggleItem(${idx})" ${disabledAttr} style="transform:scale(1.2); cursor:pointer;">
            </td>
            <td>
                <div style="font-weight:700;">${item.nama_barang}</div>
                <div style="font-size:11px; color:var(--text-muted); font-family:monospace;">${item.kode_barang} &bull; ${item.satuan}</div>
            </td>
            <td style="text-align:right; font-weight:600;">${item.jumlah_diterima.toLocaleString()} ${item.satuan}</td>
            <td style="text-align:right; color:var(--text-muted);">${item.jumlah_diretur.toLocaleString()} ${item.satuan}</td>
            <td style="text-align:right;">
                <span class="badge" style="background:${item.sisa_retur > 0 ? 'rgba(59,130,246,0.15)' : 'rgba(239,68,68,0.15)'}; color:${item.sisa_retur > 0 ? '#93c5fd' : '#fca5a5'}; padding:3px 8px; border-radius:10px; font-weight:700;">
                    ${item.sisa_retur.toLocaleString()} ${item.satuan}
                </span>
            </td>
            <td style="text-align:right;">
                <span class="badge" style="background:${item.stok_gudang > 0 ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)'}; color:${item.stok_gudang > 0 ? '#86efac' : '#fca5a5'}; padding:3px 8px; border-radius:10px; font-weight:700;">
                    ${item.stok_gudang.toLocaleString()} ${item.satuan}
                </span>
            </td>
            <td style="text-align:right;">
                <input type="number" id="qty-${idx}" class="form-control" style="text-align:right;" min="1" max="${maxBisaRetur}" value="${maxBisaRetur > 0 ? 1 : 0}" ${disabledAttr} disabled oninput="calculateSubtotal(${idx})">
                <input type="hidden" id="detail-id-${idx}" value="${item.detail_id}" disabled>
                <input type="hidden" id="barang-id-${idx}" value="${item.barang_id}" disabled>
                <input type="hidden" id="harga-${idx}" value="${item.harga_satuan}" disabled>
                ${maxBisaRetur <= 0 ? '<div style="font-size:10px; color:#fca5a5; margin-top:2px;">Kouta retur habis / stok fisik 0</div>' : ''}
            </td>
            <td style="text-align:right; font-family:monospace;">Rp ${Math.round(item.harga_satuan).toLocaleString('id-ID')}</td>
            <td style="text-align:right; font-family:monospace; font-weight:700;" id="subtotal-${idx}">Rp 0</td>
        `;
        tbody.appendChild(tr);
    });

    updateSummary();
}

function toggleItem(idx) {
    const chk = document.getElementById(`check-${idx}`);
    const qtyInput = document.getElementById(`qty-${idx}`);
    const detailIdInput = document.getElementById(`detail-id-${idx}`);
    const barangIdInput = document.getElementById(`barang-id-${idx}`);
    const hargaInput = document.getElementById(`harga-${idx}`);
    const row = document.getElementById(`row-${idx}`);

    if (chk.checked) {
        qtyInput.disabled = false;
        detailIdInput.disabled = false;
        barangIdInput.disabled = false;
        hargaInput.disabled = false;

        // Berikan name attribute agar terkirim ke server
        qtyInput.name = `items[${idx}][jumlah]`;
        detailIdInput.name = `items[${idx}][detail_barang_masuk_id]`;
        barangIdInput.name = `items[${idx}][barang_id]`;
        hargaInput.name = `items[${idx}][harga]`;

        row.style.background = 'rgba(239, 68, 68, 0.06)';
        calculateSubtotal(idx);
    } else {
        qtyInput.disabled = true;
        detailIdInput.disabled = true;
        barangIdInput.disabled = true;
        hargaInput.disabled = true;

        qtyInput.removeAttribute('name');
        detailIdInput.removeAttribute('name');
        barangIdInput.removeAttribute('name');
        hargaInput.removeAttribute('name');

        row.style.background = 'transparent';
        document.getElementById(`subtotal-${idx}`).textContent = 'Rp 0';
    }

    updateSummary();
}

function calculateSubtotal(idx) {
    const chk = document.getElementById(`check-${idx}`);
    if (!chk.checked) return;

    const qtyInput = document.getElementById(`qty-${idx}`);
    const harga = parseFloat(document.getElementById(`harga-${idx}`).value) || 0;
    const item = availableItems[idx];
    const maxBisaRetur = Math.min(item.sisa_retur, item.stok_gudang);

    let val = parseInt(qtyInput.value) || 0;
    if (val < 1) val = 1;
    if (val > maxBisaRetur) {
        alert(`Jumlah retur tidak boleh melebihi sisa retur penerimaan (${item.sisa_retur}) dan stok fisik gudang (${item.stok_gudang})`);
        val = maxBisaRetur;
        qtyInput.value = val;
    }

    const subtotal = val * harga;
    document.getElementById(`subtotal-${idx}`).textContent = 'Rp ' + Math.round(subtotal).toLocaleString('id-ID');
    updateSummary();
}

function updateSummary() {
    let totalUnit = 0;
    let totalNominal = 0;
    let checkedCount = 0;

    availableItems.forEach((item, idx) => {
        const chk = document.getElementById(`check-${idx}`);
        if (chk && chk.checked) {
            checkedCount++;
            const qty = parseInt(document.getElementById(`qty-${idx}`).value) || 0;
            const harga = parseFloat(document.getElementById(`harga-${idx}`).value) || 0;
            totalUnit += qty;
            totalNominal += (qty * harga);
        }
    });

    document.getElementById('itemCountBadge').textContent = `${checkedCount} barang terpilih`;
    document.getElementById('totalUnitCell').textContent = `${totalUnit.toLocaleString()} Unit`;
    document.getElementById('totalNominalCell').textContent = 'Rp ' + Math.round(totalNominal).toLocaleString('id-ID');

    document.getElementById('btnSubmit').disabled = (checkedCount === 0 || totalUnit === 0);
}

function handleSubmit(form) {
    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    return true;
}
</script>
@endpush
@endsection
