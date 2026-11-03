@extends('layouts.app')

@section('title', 'Tambah Adjustment Stok')
@section('page-title', 'Adjustment Stok')
@section('breadcrumb', 'SBS Warehouse / Adjustment / Tambah')

@section('content')
<div style="max-width:960px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Formulir Tambah Adjustment Stok</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Koreksi jumlah stok barang karena selisih opname fisik, kerusakan, atau kehilangan</p>
        </div>
        <a href="{{ route('adjustment.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    @if(session('error'))
    <div style="background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; padding:14px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:flex-start; gap:12px; font-size:13.5px; line-height:1.5;">
        <i class="fas fa-triangle-exclamation" style="font-size:18px; margin-top:2px; flex-shrink:0;"></i>
        <div>
            <strong>Transaksi Ditolak:</strong> {{ session('error') }}
        </div>
    </div>
    @endif

    @if($errors->any())
    <div style="background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; padding:14px 18px; border-radius:10px; margin-bottom:20px;">
        <div style="font-weight:700; margin-bottom:6px; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-circle-exclamation"></i> Terjadi kesalahan input:
        </div>
        <ul style="margin:0; padding-left:20px; font-size:13px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('adjustment.store') }}" method="POST" id="formAdjustment">
        @csrf
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title-bar">
                <h3><i class="fas fa-file-pen" style="color:var(--warning); margin-right:8px;"></i> Informasi Adjustment</h3>
            </div>
            <div class="card-body" style="padding:24px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div class="form-group">
                    <label>No. Transaksi</label>
                    <input type="text" name="no_transaksi" value="{{ old('no_transaksi', $noTransaksi) }}" class="form-control" readonly style="font-family:monospace; font-weight:700; color:var(--accent);">
                </div>
                <div class="form-group">
                    <label>Tanggal Adjustment <span style="color:var(--danger);">*</span></label>
                    <input type="date" name="tanggal_adjustment" value="{{ old('tanggal_adjustment', now()->toDateString()) }}" class="form-control" required>
                    @error('tanggal_adjustment')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label>Jenis Adjustment <span style="color:var(--danger);">*</span></label>
                    <select name="jenis" class="form-control" required id="jenisSelect">
                        <option value="">-- Pilih Jenis --</option>
                        <option value="penambahan" {{ old('jenis') === 'penambahan' ? 'selected' : '' }}>Penambahan Stok (+)</option>
                        <option value="pengurangan" {{ old('jenis') === 'pengurangan' ? 'selected' : '' }}>Pengurangan Stok (-)</option>
                    </select>
                    <small id="jenisHelp" style="display:block; font-size:11.5px; color:var(--text-muted); margin-top:4px;">
                        Pilih <strong>Pengurangan</strong> jika barang rusak/hilang, atau <strong>Penambahan</strong> jika barang ditemukan/kelebihan stok.
                    </small>
                    @error('jenis')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label>Alasan Penyesuaian <span style="color:var(--danger);">*</span></label>
                    <input type="text" name="alasan" value="{{ old('alasan') }}" class="form-control" placeholder="Contoh: Koreksi Opname Fisik, Rusak di Gudang, Selisih Muat..." required>
                    @error('alasan')<div style="color:#fca5a5; font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Keterangan Tambahan</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan detail mengenai penyesuaian ini...">{{ old('keterangan') }}</textarea>
                </div>
            </div>
        </div>

        <!-- ITEM BARANG -->
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title-bar" style="display:flex; justify-content:space-between; align-items:center;">
                <h3><i class="fas fa-boxes-stacked" style="color:var(--accent); margin-right:8px;"></i> Daftar Barang yang Disesuaikan</h3>
                <button type="button" onclick="tambahBaris()" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Tambah Baris
                </button>
            </div>
            <div class="table-responsive">
                <table class="tbl" id="tabelItems">
                    <thead>
                        <tr>
                            <th style="min-width:280px;">Barang</th>
                            <th style="min-width:140px;">Stok Tersedia</th>
                            <th style="min-width:180px;">Jumlah Adjust <span style="color:var(--danger);">*</span></th>
                            <th style="min-width:160px;">Harga Satuan (Rp)</th>
                            <th style="text-align:center; width:60px;">Hapus</th>
                        </tr>
                    </thead>
                    <tbody id="itemBody">
                        <tr class="item-row" id="row-0">
                            <td>
                                <select name="items[0][barang_id]" class="form-control barang-select" required onchange="updateStok(this, 0)">
                                    <option value="">-- Pilih Barang --</option>
                                    @foreach($barangList as $b)
                                        <option value="{{ $b->id }}" data-stok="{{ $b->stok }}" data-harga="{{ $b->harga_beli }}" data-satuan="{{ $b->satuan ?? 'unit' }}" data-nama="{{ $b->nama_barang }}">
                                            {{ $b->nama_barang }} (Tersedia: {{ number_format($b->stok, 0, ',', '.') }} {{ $b->satuan ?? 'unit' }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <div style="position:relative;">
                                    <input type="text" class="form-control stok-display" id="stok-display-0" readonly placeholder="-" style="background:rgba(255,255,255,0.03); font-weight:600;">
                                    <input type="hidden" id="stok-val-0" value="0">
                                </div>
                            </td>
                            <td>
                                <div>
                                    <input type="number" name="items[0][jumlah]" id="jumlah-0" class="form-control jumlah-input" min="1" placeholder="0" required oninput="validateJumlah(0)">
                                    <div id="warn-0" style="display:none; font-size:11px; color:#fca5a5; margin-top:4px; font-weight:600;"></div>
                                </div>
                            </td>
                            <td>
                                <input type="number" name="items[0][harga]" class="form-control" min="0" step="100" placeholder="0" id="harga-0" required>
                            </td>
                            <td style="text-align:center;">
                                <button type="button" onclick="hapusBaris(0)" class="btn btn-sm btn-danger" title="Hapus baris"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div style="padding:14px 20px; background:rgba(255,255,255,0.01); border-top:1px solid var(--border-color); font-size:12px; color:var(--text-muted); display:flex; align-items:center; gap:8px;">
                <i class="fas fa-shield-halved" style="color:var(--accent);"></i>
                <span><strong>Perlindungan Integritas Data:</strong> Pada pengurangan stok, sistem akan menolak transaksi jika jumlah melebihi stok fisik yang tersedia di gudang.</span>
            </div>
        </div>

        <div style="display:flex; gap:12px; justify-content:flex-end;">
            <a href="{{ route('adjustment.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" id="btnSubmit">
                <i class="fas fa-save"></i> Simpan Adjustment
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
let rowCount = 1;
const barangOptions = `
    <option value="">-- Pilih Barang --</option>
    @foreach($barangList as $b)
        <option value="{{ $b->id }}" data-stok="{{ $b->stok }}" data-harga="{{ $b->harga_beli }}" data-satuan="{{ $b->satuan ?? 'unit' }}" data-nama="{{ $b->nama_barang }}">
            {{ $b->nama_barang }} (Tersedia: {{ number_format($b->stok, 0, ',', '.') }} {{ $b->satuan ?? 'unit' }})
        </option>
    @endforeach
`;

function updateStok(select, idx) {
    const opt = select.options[select.selectedIndex];
    const stok = opt ? (opt.dataset.stok ?? '0') : '0';
    const harga = opt ? (opt.dataset.harga ?? '0') : '0';
    const satuan = opt ? (opt.dataset.satuan ?? '') : '';

    const stokDisplay = document.getElementById('stok-display-' + idx);
    const stokVal = document.getElementById('stok-val-' + idx);
    const hargaField = document.getElementById('harga-' + idx);

    if (stokDisplay) {
        stokDisplay.value = opt && opt.value ? `${Number(stok).toLocaleString('id-ID')} ${satuan}` : '-';
    }
    if (stokVal) {
        stokVal.value = stok;
    }
    if (hargaField && !hargaField.value) {
        hargaField.value = harga;
    }

    validateJumlah(idx);
}

function validateJumlah(idx) {
    const jenisSelect = document.getElementById('jenisSelect');
    const jenis = jenisSelect ? jenisSelect.value : '';
    const stokValElem = document.getElementById('stok-val-' + idx);
    const jumlahInput = document.getElementById('jumlah-' + idx);
    const warnElem = document.getElementById('warn-' + idx);

    if (!jumlahInput || !stokValElem || !warnElem) return;

    const stok = parseInt(stokValElem.value, 10) || 0;
    const jumlah = parseInt(jumlahInput.value, 10) || 0;

    if (jenis === 'pengurangan') {
        jumlahInput.setAttribute('max', stok);
        if (jumlah > stok) {
            warnElem.style.display = 'block';
            warnElem.innerHTML = `<i class="fas fa-circle-exclamation"></i> Melebihi stok! Maks: ${stok.toLocaleString('id-ID')}`;
            jumlahInput.style.borderColor = 'var(--danger)';
            jumlahInput.style.boxShadow = '0 0 0 2px rgba(239, 68, 68, 0.2)';
            return false;
        } else {
            warnElem.style.display = 'none';
            warnElem.innerHTML = '';
            jumlahInput.style.borderColor = '';
            jumlahInput.style.boxShadow = '';
            return true;
        }
    } else {
        jumlahInput.removeAttribute('max');
        warnElem.style.display = 'none';
        warnElem.innerHTML = '';
        jumlahInput.style.borderColor = '';
        jumlahInput.style.boxShadow = '';
        return true;
    }
}

function validateAllRows() {
    let isValid = true;
    const rows = document.querySelectorAll('#itemBody .item-row');
    rows.forEach(row => {
        const idParts = row.id.split('-');
        const idx = idParts[1];
        if (!validateJumlah(idx)) {
            isValid = false;
        }
    });
    return isValid;
}

document.getElementById('jenisSelect')?.addEventListener('change', function() {
    validateAllRows();
});

function tambahBaris() {
    const idx = rowCount++;
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.id = 'row-' + idx;
    tr.innerHTML = `
        <td>
            <select name="items[${idx}][barang_id]" class="form-control barang-select" required onchange="updateStok(this, ${idx})">
                ${barangOptions}
            </select>
        </td>
        <td>
            <div style="position:relative;">
                <input type="text" class="form-control stok-display" id="stok-display-${idx}" readonly placeholder="-" style="background:rgba(255,255,255,0.03); font-weight:600;">
                <input type="hidden" id="stok-val-${idx}" value="0">
            </div>
        </td>
        <td>
            <div>
                <input type="number" name="items[${idx}][jumlah]" id="jumlah-${idx}" class="form-control jumlah-input" min="1" placeholder="0" required oninput="validateJumlah(${idx})">
                <div id="warn-0" id="warn-${idx}" style="display:none; font-size:11px; color:#fca5a5; margin-top:4px; font-weight:600;"></div>
            </div>
        </td>
        <td>
            <input type="number" name="items[${idx}][harga]" class="form-control" min="0" step="100" placeholder="0" id="harga-${idx}" required>
        </td>
        <td style="text-align:center;">
            <button type="button" onclick="hapusBaris(${idx})" class="btn btn-sm btn-danger" title="Hapus baris"><i class="fas fa-trash"></i></button>
        </td>
    `;
    // Fix warning id
    document.getElementById('itemBody').appendChild(tr);
    const appendedWarn = tr.querySelector('.jumlah-input').parentElement.querySelector('div');
    if (appendedWarn) appendedWarn.id = 'warn-' + idx;
}

function hapusBaris(idx) {
    const row = document.getElementById('row-' + idx);
    const allRows = document.querySelectorAll('#itemBody .item-row');
    if (allRows.length > 1 && row) {
        row.remove();
    } else {
        alert('Minimal harus ada 1 baris item barang.');
    }
}

// Intercept form submission
document.getElementById('formAdjustment')?.addEventListener('submit', function(e) {
    const jenis = document.getElementById('jenisSelect')?.value;
    const rows = document.querySelectorAll('#itemBody .item-row');
    const selectedBarangIds = [];

    for (let row of rows) {
        const idParts = row.id.split('-');
        const idx = idParts[1];
        const barangSelect = row.querySelector('.barang-select');
        const jumlahInput = document.getElementById('jumlah-' + idx);
        const stokValElem = document.getElementById('stok-val-' + idx);

        const barangId = barangSelect?.value;
        const jumlah = parseInt(jumlahInput?.value, 10) || 0;
        const stok = parseInt(stokValElem?.value, 10) || 0;
        const opt = barangSelect?.options[barangSelect.selectedIndex];
        const namaBarang = opt ? (opt.dataset.nama || 'Barang') : 'Barang';

        if (!barangId) {
            e.preventDefault();
            alert('Mohon pilih barang untuk setiap baris.');
            barangSelect?.focus();
            return;
        }

        // Cek duplikasi barang
        if (selectedBarangIds.includes(barangId)) {
            e.preventDefault();
            alert(`Barang "${namaBarang}" dipilih lebih dari satu kali. Gabungkan jumlah penyesuaian pada satu baris.`);
            barangSelect?.focus();
            return;
        }
        selectedBarangIds.push(barangId);

        // Validasi jumlah <= 0
        if (jumlah <= 0) {
            e.preventDefault();
            alert(`Jumlah penyesuaian untuk "${namaBarang}" harus lebih dari 0.`);
            jumlahInput?.focus();
            return;
        }

        // Validasi pengurangan melebihi stok
        if (jenis === 'pengurangan' && jumlah > stok) {
            e.preventDefault();
            alert(`Jumlah pengurangan untuk "${namaBarang}" (${jumlah.toLocaleString('id-ID')}) melebihi stok yang tersedia (${stok.toLocaleString('id-ID')})!\n\nTransaksi dibatalkan demi menjaga integritas data persediaan.`);
            jumlahInput?.focus();
            return;
        }
    }
});
</script>
@endpush
