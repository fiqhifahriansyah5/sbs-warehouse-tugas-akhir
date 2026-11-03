@extends('layouts.app')

@section('title', 'Jenis Barang')
@section('page-title', 'Kategori Jenis Barang')
@section('breadcrumb', 'SBS Warehouse / Master Data / Jenis Barang')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
    <div>
        <h2 style="font-size:20px; font-weight:800; letter-spacing:-0.3px;">Klasifikasi & Jenis Produk</h2>
        <p style="font-size:13px; color:var(--text-muted); margin-top:2px;">Kategori pengelompokan minyak herbal atsiri dan turunan komoditas CV SBS</p>
    </div>
</div>

<div class="section-grid" style="grid-template-columns: 1fr 2fr; align-items:start;">
    <!-- FORM TAMBAH JENIS -->
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-plus-circle" style="color:var(--primary-light); margin-right:8px;"></i> Tambah Jenis Baru</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('jenis-barang.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>Kode Kategori / Jenis <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="kode_jenis" value="{{ old('kode_jenis') }}" placeholder="Contoh: MKP, MSR" class="form-control" style="text-transform:uppercase;" required>
                </div>

                <div class="form-group">
                    <label>Nama Kategori / Jenis <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama_jenis" value="{{ old('nama_jenis') }}" placeholder="Contoh: Minyak Kayu Putih" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Keterangan Deskripsi</label>
                    <textarea name="keterangan" rows="3" class="form-control" placeholder="Deskripsi tanaman atau bahan baku...">{{ old('keterangan') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">
                    <i class="fas fa-floppy-disk"></i> Simpan Jenis Barang
                </button>
            </form>
        </div>
    </div>

    <!-- TABEL DAFTAR JENIS -->
    <div class="card">
        <div class="card-title-bar">
            <h3><i class="fas fa-tags" style="color:var(--accent); margin-right:8px;"></i> Daftar Kategori ({{ $jenisBarangList->total() }})</h3>
        </div>
        <div class="table-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:60px;">No</th>
                        <th>Kode</th>
                        <th>Nama Kategori</th>
                        <th>Keterangan</th>
                        <th style="text-align:center;">Jumlah Produk</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jenisBarangList as $index => $item)
                    <tr>
                        <td style="color:var(--text-muted);">{{ $jenisBarangList->firstItem() + $index }}</td>
                        <td>
                            <span class="badge badge-primary" style="font-family:monospace; font-size:12px;">
                                {{ $item->kode_jenis }}
                            </span>
                        </td>
                        <td style="font-weight:600; color:var(--text-primary);">{{ $item->nama_jenis }}</td>
                        <td style="font-size:12.5px; color:var(--text-muted); max-width:260px;">{{ $item->keterangan ?: '-' }}</td>
                        <td style="text-align:center;">
                            <span class="badge badge-info" style="font-size:12px;">
                                {{ $item->barang_count }} Barang
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex; gap:6px;">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="editModal({{ $item->id }}, '{{ addslashes($item->kode_jenis) }}', '{{ addslashes($item->nama_jenis) }}', '{{ addslashes($item->keterangan) }}')" title="Edit Kategori">
                                    <i class="fas fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('{{ route('jenis-barang.destroy', $item->id) }}', 'Apakah Anda yakin ingin menghapus kategori {{ addslashes($item->nama_jenis) }}?')" title="Hapus Kategori">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:30px; color:var(--text-muted);">
                            Belum ada jenis barang.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jenisBarangList->hasPages())
        <div class="pagination-bar">
            <div>{{ $jenisBarangList->links() }}</div>
        </div>
        @endif
    </div>
</div>

<!-- MODAL EDIT JENIS -->
<div id="modalEdit" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); backdrop-filter:blur(6px); z-index:999; align-items:center; justify-content:center;">
    <div class="card" style="width:100%; max-width:480px; box-shadow:0 20px 50px rgba(0,0,0,0.5);">
        <div class="card-title-bar">
            <h3><i class="fas fa-pen-to-square" style="color:var(--primary-light); margin-right:8px;"></i> Edit Jenis Barang</h3>
            <button type="button" onclick="closeModal()" style="background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:16px;">&times;</button>
        </div>
        <div class="card-body">
            <form id="formEditJenis" method="POST">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label>Kode Kategori</label>
                    <input type="text" id="editKode" name="kode_jenis" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nama Kategori</label>
                    <input type="text" id="editNama" name="nama_jenis" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea id="editKet" name="keterangan" rows="3" class="form-control"></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function editModal(id, kode, nama, ket) {
        const modal = document.getElementById('modalEdit');
        const form = document.getElementById('formEditJenis');
        form.action = `/jenis-barang/${id}`;
        document.getElementById('editKode').value = kode;
        document.getElementById('editNama').value = nama;
        document.getElementById('editKet').value = ket || '';
        modal.style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('modalEdit').style.display = 'none';
    }
</script>
@endpush
