@extends('layouts.app')

@section('title', 'Tambah Retur Masuk')
@section('page-title', 'Retur Masuk')
@section('breadcrumb', 'SBS Warehouse / Retur Masuk / Tambah')

@section('content')
<div style="max-width:1000px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Formulir Tambah Retur Masuk</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Penerimaan pengembalian barang dari pelanggan (hanya barang berstatus layak yang menambah stok tersedia)</p>
        </div>
        <a href="{{ route('retur-masuk.index') }}" class="btn btn-secondary">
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

    <form action="{{ route('retur-masuk.store') }}" method="POST" id="formReturMasuk" onsubmit="handleSubmit(this)">
        @csrf
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title-bar">
                <h3><i class="fas fa-file-pen" style="color:#86efac; margin-right:8px;"></i> Informasi Retur Masuk (dari Pelanggan)</h3>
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
                    <label>Referensi Transaksi Barang Keluar Asal (Opsional)</label>
                    <select name="barang_keluar_id" id="barang_keluar_id" class="form-control" onchange="onBarangKeluarChange(this.value)">
                        <option value="">-- Tanpa Transaksi Keluar (Input Bebas) --</option>
                        @foreach($barangKeluarList as $bk)
                            <option value="{{ $bk->id }}" {{ old('barang_keluar_id') == $bk->id ? 'selected' : '' }}>
                                {{ $bk->no_transaksi }} - {{ $bk->tujuan }} ({{ $bk->tanggal_keluar->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                    <div style="font-size:11px; color:var(--text-muted); margin-top:4px;">
                        Pilih jika retur berasal dari pengiriman barang keluar sebelumnya untuk membatasi kuota retur secara akurat.
                    </div>
                </div>

                <div class="form-group">
                    <label>Nama Pelanggan / Pengirim Retur <span style="color:var(--danger);">*</span></label>
                    <input type="text" name="pelanggan" id="pelanggan" value="{{ old('pelanggan') }}" class="form-control" placeholder="Contoh: Apotek Sehat Bahagia..." required>
                    @error('pelanggan')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Alasan Retur Masuk <span style="color:var(--danger);">*</span></label>
                    <input type="text" name="alasan" value="{{ old('alasan') }}" class="form-control" placeholder="Contoh: Kemasan penyok, kelebihan kirim dari pesanan..." required>
                    @error('alasan')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>No. Referensi (Surat Jalan / Bukti Retur)</label>
                    <input type="text" name="no_referensi" value="{{ old('no_referensi') }}" class="form-control" placeholder="Opsional (contoh: RET-CUST-01)...">
                </div>

                <div class="form-group" style="grid-column:1/-1;">
                    <label>Keterangan Tambahan</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan opsional...">{{ old('keterangan') }}</textarea>
                </div>
            </div>
        </div>

        <!-- DAFTAR ITEM BARANG -->
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center;">
                <h3><i class="fas fa-boxes-stacked" style="color:var(--accent); margin-right:8px;"></i> Daftar Barang yang Dikembalikan</h3>
                <div id="manualAddContainer">
                    <button type="button" onclick="tambahBarisManual()" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Baris Barang
                    </button>
                </div>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-responsive">
                    <table class="tbl" id="tabelItems">
                        <thead>
                            <tr style="background:rgba(255,255,255,0.02);">
                                <th>Barang</th>
                                <th style="width:130px; text-align:right;">Qty Retur</th>
                                <th style="width:180px;">Kondisi Barang</th>
                                <th style="width:150px; text-align:right;">Harga Satuan (Rp)</th>
                                <th style="width:150px; text-align:right;">Subtotal (Rp)</th>
                                <th style="width:60px; text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="itemBody">
                            <!-- Diisi via JavaScript -->
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:700; background:rgba(255,255,255,0.04);">
                                <td colspan="3" style="text-align:right;">Total Nilai Retur Masuk:</td>
                                <td></td>
                                <td id="totalNominalCell" style="text-align:right; color:#86efac;">Rp 0</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="padding:16px 20px; background:rgba(255,255,255,0.01); border-top:1px solid rgba(255,255,255,0.05); font-size:12.5px; color:var(--text-muted); display:flex; gap:20px;">
                    <div><i class="fas fa-circle-check" style="color:#86efac; margin-right:4px;"></i> <strong>Kondisi Layak:</strong> Barang langsung masuk kembali menambah stok fisik yang tersedia.</div>
                    <div><i class="fas fa-triangle-exclamation" style="color:#f87171; margin-right:4px;"></i> <strong>Kondisi Rusak:</strong> Barang dicatat untuk audit/karantina dan <u>TIDAK</u> menambah stok siap jual.</div>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:12px; justify-content:flex-end;">
            <a href="{{ route('retur-masuk.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" id="btnSubmit" class="btn btn-success" style="background:#16a34a;">
                <i class="fas fa-save"></i> Konfirmasi & Simpan Retur Masuk
            </button>
        </div>
    </form>
</div>

<!-- Master Barang Cache untuk Input Manual -->
<div id="masterBarangOptions" style="display:none;">
    <option value="">-- Pilih Barang --</option>
    @foreach($barangList as $b)
        <option value="{{ $b->id }}" data-satuan="{{ $b->satuan }}" data-harga="{{ $b->harga_jual }}" data-kode="{{ $b->kode_barang }}">
            {{ $b->nama_barang }} ({{ $b->satuan }})
        </option>
    @endforeach
</div>

@push('scripts')
<script>
let manualRowCount = 0;
let isLinkedToBk = false;

function onBarangKeluarChange(bkId) {
    const tbody = document.getElementById('itemBody');
    const manualBtn = document.getElementById('manualAddContainer');
    const pelangganInput = document.getElementById('pelanggan');

    tbody.innerHTML = '';
    manualRowCount = 0;

    if (!bkId) {
        isLinkedToBk = false;
        manualBtn.style.display = 'block';
        tambahBarisManual();
        return;
    }

    isLinkedToBk = true;
    manualBtn.style.display = 'none';

    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px;"><i class="fas fa-spinner fa-spin"></i> Memuat detail barang keluar...</td></tr>';

    fetch(`{{ url('retur-masuk/barang-keluar-detail') }}/${bkId}`)
        .then(res => res.json())
        .then(data => {
            tbody.innerHTML = '';
            if (data.pelanggan && !pelangganInput.value) {
                pelangganInput.value = data.pelanggan;
            }

            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#fca5a5;">Tidak ada item dalam transaksi ini.</td></tr>';
                return;
            }

            data.items.forEach((item, idx) => {
                const sisa = item.sisa_retur;
                const tr = document.createElement('tr');
                tr.id = `row-bk-${idx}`;
                tr.innerHTML = `
                    <td>
                        <div style="font-weight:700;">${item.nama_barang}</div>
                        <div style="font-size:11px; color:var(--text-muted); font-family:monospace;">
                            ${item.kode_barang} &bull; Awal Keluar: <strong>${item.jumlah_keluar}</strong> &bull; Sudah Retur: ${item.jumlah_diretur} &bull; 
                            <span style="color:${sisa > 0 ? '#93c5fd' : '#fca5a5'}; font-weight:700;">Sisa Kuota: ${sisa} ${item.satuan}</span>
                        </div>
                        <input type="hidden" name="items[${idx}][barang_id]" value="${item.barang_id}">
                        <input type="hidden" name="items[${idx}][detail_barang_keluar_id]" value="${item.detail_id}">
                    </td>
                    <td style="text-align:right;">
                        <input type="number" name="items[${idx}][jumlah]" id="qty-${idx}" class="form-control" style="text-align:right;" 
                               min="1" max="${sisa}" value="${sisa > 0 ? 1 : 0}" ${sisa <= 0 ? 'disabled' : ''} oninput="calcSubtotal(${idx})">
                        ${sisa <= 0 ? '<div style="font-size:10px; color:#fca5a5;">Kuota retur habis</div>' : ''}
                    </td>
                    <td>
                        <select name="items[${idx}][kondisi]" class="form-control" style="font-weight:600;">
                            <option value="layak" style="color:#86efac;">Layak (Masuk Stok)</option>
                            <option value="rusak" style="color:#fca5a5;">Rusak (Karantina / Afkir)</option>
                        </select>
                    </td>
                    <td style="text-align:right;">
                        <input type="number" name="items[${idx}][harga]" id="harga-${idx}" class="form-control" style="text-align:right;" 
                               value="${Math.round(item.harga_satuan)}" readonly style="background:rgba(255,255,255,0.03);">
                    </td>
                    <td style="text-align:right; font-family:monospace; font-weight:700;" id="subtotal-${idx}">
                        Rp 0
                    </td>
                    <td style="text-align:center;">
                        <button type="button" onclick="hapusBaris('row-bk-${idx}')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                    </td>
                `;
                tbody.appendChild(tr);
                calcSubtotal(idx);
            });
            updateTotal();
        })
        .catch(err => {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#fca5a5;">Gagal memuat barang keluar: ' + err.message + '</td></tr>';
        });
}

function tambahBarisManual() {
    const tbody = document.getElementById('itemBody');
    const idx = manualRowCount++;
    const masterOptions = document.getElementById('masterBarangOptions').innerHTML;

    const tr = document.createElement('tr');
    tr.id = `row-manual-${idx}`;
    tr.innerHTML = `
        <td>
            <select name="items[${idx}][barang_id]" id="barang-select-${idx}" class="form-control" required onchange="onManualBarangSelect(${idx})">
                ${masterOptions}
            </select>
        </td>
        <td style="text-align:right;">
            <input type="number" name="items[${idx}][jumlah]" id="qty-${idx}" class="form-control" style="text-align:right;" min="1" value="1" required oninput="calcSubtotal(${idx})">
        </td>
        <td>
            <select name="items[${idx}][kondisi]" class="form-control" style="font-weight:600;">
                <option value="layak" style="color:#86efac;">Layak (Masuk Stok)</option>
                <option value="rusak" style="color:#fca5a5;">Rusak (Karantina / Afkir)</option>
            </select>
        </td>
        <td style="text-align:right;">
            <input type="number" name="items[${idx}][harga]" id="harga-${idx}" class="form-control" style="text-align:right;" min="0" step="100" value="0" oninput="calcSubtotal(${idx})">
        </td>
        <td style="text-align:right; font-family:monospace; font-weight:700;" id="subtotal-${idx}">
            Rp 0
        </td>
        <td style="text-align:center;">
            <button type="button" onclick="hapusBaris('row-manual-${idx}')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
    updateTotal();
}

function onManualBarangSelect(idx) {
    const sel = document.getElementById(`barang-select-${idx}`);
    const selectedOpt = sel.options[sel.selectedIndex];
    const harga = parseFloat(selectedOpt.getAttribute('data-harga')) || 0;
    document.getElementById(`harga-${idx}`).value = Math.round(harga);
    calcSubtotal(idx);
}

function calcSubtotal(idx) {
    const qtyInput = document.getElementById(`qty-${idx}`);
    const hargaInput = document.getElementById(`harga-${idx}`);
    if (!qtyInput || !hargaInput) return;

    const qty = parseInt(qtyInput.value) || 0;
    const harga = parseFloat(hargaInput.value) || 0;
    const subtotal = qty * harga;

    const subEl = document.getElementById(`subtotal-${idx}`);
    if (subEl) {
        subEl.textContent = 'Rp ' + Math.round(subtotal).toLocaleString('id-ID');
    }
    updateTotal();
}

function hapusBaris(rowId) {
    const row = document.getElementById(rowId);
    if (row) {
        row.remove();
        updateTotal();
    }
}

function updateTotal() {
    let totalNominal = 0;
    let countRows = 0;

    const rows = document.querySelectorAll('#itemBody tr');
    rows.forEach(tr => {
        const subtotalEl = tr.querySelector('[id^="subtotal-"]');
        if (subtotalEl) {
            countRows++;
            const text = subtotalEl.textContent.replace(/[^0-9]/g, '');
            totalNominal += parseInt(text) || 0;
        }
    });

    document.getElementById('totalNominalCell').textContent = 'Rp ' + totalNominal.toLocaleString('id-ID');
    document.getElementById('btnSubmit').disabled = (countRows === 0);
}

function handleSubmit(form) {
    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    return true;
}

// Inisialisasi awal jika tanpa barang_keluar
document.addEventListener('DOMContentLoaded', function () {
    const bkSelect = document.getElementById('barang_keluar_id');
    if (!bkSelect.value) {
        tambahBarisManual();
    } else {
        onBarangKeluarChange(bkSelect.value);
    }
});
</script>
@endpush
@endsection
