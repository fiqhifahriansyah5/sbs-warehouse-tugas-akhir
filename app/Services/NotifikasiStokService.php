<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Notifikasi;
use App\Models\PengendalianPersediaan;
use Illuminate\Support\Facades\DB;

class NotifikasiStokService
{
    /**
     * Evaluasi kondisi stok barang terhadap Reorder Point (ROP) dan Safety Stock (SS).
     * Kolom stok_minimum manual pada master barang tidak lagi menjadi acuan status notifikasi otomatis.
     * Membuat, memperbarui, atau menyelesaikan notifikasi stok secara deterministik dan idempoten.
     */
    public function evaluasiStok(Barang|int $barang): ?Notifikasi
    {
        $barangId = $barang instanceof Barang ? $barang->id : (int) $barang;

        return DB::transaction(function () use ($barangId) {
            // Ambil data barang segar dari database dengan lock for update bila dalam transaksi
            $model = Barang::lockForUpdate()->find($barangId);
            if (! $model || ! $model->is_active) {
                return null;
            }

            $stokAktual = (int) $model->stok;

            // Ambil parameter ROP dan Safety Stock terbaru yang tersimpan untuk barang ini
            $latestPengendalian = PengendalianPersediaan::where('barang_id', $model->id)
                ->latest('id')
                ->first();

            $rop = ($latestPengendalian && (float) $latestPengendalian->reorder_point > 0)
                ? (float) $latestPengendalian->reorder_point
                : null;

            $safetyStock = ($latestPengendalian && $latestPengendalian->safety_stock !== null)
                ? (float) $latestPengendalian->safety_stock
                : null;

            // Tentukan status kondisi persediaan (HABIS > KRITIS > MENIPIS > AMAN)
            $kondisi = $this->tentukanKondisi($stokAktual, $safetyStock, $rop);

            // Ambil notifikasi aktif/terakhir yang belum dibaca untuk barang ini
            $latestUnreadNotif = Notifikasi::where('barang_id', $model->id)
                ->where('is_read', false)
                ->latest('id')
                ->first();

            // 1. KONDISI STOK HABIS (stok == 0) — Prioritas Tertinggi
            if ($kondisi === 'stok_habis') {
                if ($latestUnreadNotif && $latestUnreadNotif->tipe === 'stok_habis') {
                    $latestUnreadNotif->update([
                        'stok_saat_ini' => $stokAktual,
                        'rop_saat_ini' => $rop ?? 0,
                        'safety_stock_saat_ini' => $safetyStock ?? 0,
                        'pesan' => $this->buatPesanHabis($model),
                    ]);

                    return $latestUnreadNotif;
                }

                // Selesaikan alert kritis/warning lama yang belum dibaca agar tidak bertentangan
                Notifikasi::where('barang_id', $model->id)
                    ->where('is_read', false)
                    ->whereIn('tipe', ['stok_kritis', 'stok_warning', 'stok_aman'])
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);

                return Notifikasi::create([
                    'barang_id' => $model->id,
                    'pengguna_id' => null, // Notifikasi publik ke seluruh staf gudang
                    'tipe' => 'stok_habis',
                    'judul' => "Stok Habis — {$model->nama_barang}",
                    'pesan' => $this->buatPesanHabis($model),
                    'stok_saat_ini' => $stokAktual,
                    'rop_saat_ini' => $rop ?? 0,
                    'safety_stock_saat_ini' => $safetyStock ?? 0,
                    'is_read' => false,
                ]);
            }

            // 2. KONDISI STOK KRITIS (stok > 0 DAN stok <= Safety Stock)
            if ($kondisi === 'stok_kritis') {
                if ($latestUnreadNotif && $latestUnreadNotif->tipe === 'stok_kritis') {
                    $latestUnreadNotif->update([
                        'stok_saat_ini' => $stokAktual,
                        'rop_saat_ini' => $rop ?? 0,
                        'safety_stock_saat_ini' => $safetyStock ?? 0,
                        'pesan' => $this->buatPesanKritis($model, $stokAktual, $safetyStock),
                    ]);

                    return $latestUnreadNotif;
                }

                // Selesaikan alert lama yang tidak sesuai lagi (habis atau warning)
                Notifikasi::where('barang_id', $model->id)
                    ->where('is_read', false)
                    ->whereIn('tipe', ['stok_habis', 'stok_warning', 'stok_aman'])
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);

                return Notifikasi::create([
                    'barang_id' => $model->id,
                    'pengguna_id' => null,
                    'tipe' => 'stok_kritis',
                    'judul' => "Stok Kritis — {$model->nama_barang}",
                    'pesan' => $this->buatPesanKritis($model, $stokAktual, $safetyStock),
                    'stok_saat_ini' => $stokAktual,
                    'rop_saat_ini' => $rop ?? 0,
                    'safety_stock_saat_ini' => $safetyStock ?? 0,
                    'is_read' => false,
                ]);
            }

            // 3. KONDISI STOK MENIPIS / WARNING (stok > Safety Stock DAN stok <= ROP)
            if ($kondisi === 'stok_warning') {
                if ($latestUnreadNotif && $latestUnreadNotif->tipe === 'stok_warning') {
                    $latestUnreadNotif->update([
                        'stok_saat_ini' => $stokAktual,
                        'rop_saat_ini' => $rop ?? 0,
                        'safety_stock_saat_ini' => $safetyStock ?? 0,
                        'pesan' => $this->buatPesanWarning($model, $stokAktual, $rop),
                    ]);

                    return $latestUnreadNotif;
                }

                // Selesaikan alert lama yang tidak sesuai lagi
                Notifikasi::where('barang_id', $model->id)
                    ->where('is_read', false)
                    ->whereIn('tipe', ['stok_habis', 'stok_kritis', 'stok_aman'])
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);

                return Notifikasi::create([
                    'barang_id' => $model->id,
                    'pengguna_id' => null,
                    'tipe' => 'stok_warning',
                    'judul' => "Stok Menipis (ROP) — {$model->nama_barang}",
                    'pesan' => $this->buatPesanWarning($model, $stokAktual, $rop),
                    'stok_saat_ini' => $stokAktual,
                    'rop_saat_ini' => $rop ?? 0,
                    'safety_stock_saat_ini' => $safetyStock ?? 0,
                    'is_read' => false,
                ]);
            }

            // 4. KONDISI STOK AMAN (stok > ROP)
            if ($kondisi === 'stok_aman') {
                // Cek apakah barang sebelumnya memiliki alert aktif (habis, kritis, atau warning)
                $unresolvedAlert = Notifikasi::where('barang_id', $model->id)
                    ->where('is_read', false)
                    ->whereIn('tipe', ['stok_habis', 'stok_kritis', 'stok_warning'])
                    ->exists();

                if ($unresolvedAlert) {
                    // Tandai seluruh notifikasi bahaya/pemulihan lama sebagai terbaca (pulih ke aman)
                    Notifikasi::where('barang_id', $model->id)
                        ->where('is_read', false)
                        ->whereIn('tipe', ['stok_habis', 'stok_kritis', 'stok_warning', 'stok_aman'])
                        ->update([
                            'is_read' => true,
                            'read_at' => now(),
                        ]);

                    // Buat satu notifikasi pemulihan stok aman
                    return Notifikasi::create([
                        'barang_id' => $model->id,
                        'pengguna_id' => null,
                        'tipe' => 'stok_aman',
                        'judul' => "Stok Kembali Aman — {$model->nama_barang}",
                        'pesan' => $this->buatPesanAman($model, $stokAktual, $rop),
                        'stok_saat_ini' => $stokAktual,
                        'rop_saat_ini' => $rop ?? 0,
                        'safety_stock_saat_ini' => $safetyStock ?? 0,
                        'is_read' => false,
                    ]);
                }

                // Jika dari awal stok sudah aman, tidak perlu membuat notifikasi duplikat
                return null;
            }

            return null;
        });
    }

    /**
     * Hitung status kondisi persediaan berdasarkan aturan 4 tingkat:
     * 1. HABIS: Stok == 0 (Prioritas Tertinggi, barang tidak tersedia).
     * 2. KRITIS: 0 < Stok <= Safety Stock (Stok di bawah atau sama dengan stok pengaman).
     * 3. MENIPIS: Safety Stock < Stok <= ROP (Stok di bawah atau sama dengan titik pemesanan kembali).
     * 4. AMAN: Stok > ROP (Stok persediaan mencukupi kebutuhan operasional).
     *
     * Parameter stok_minimum manual master barang TIDAK mempengaruhi klasifikasi ini.
     *
     * @return string 'habis'|'kritis'|'menipis'|'aman'
     */
    public static function hitungStatus(int $stok, ?float $safetyStock = null, ?float $rop = null): string
    {
        // Prioritas 1: Stok Habis
        if ($stok <= 0) {
            return 'habis';
        }

        // Jika parameter ROP dan Safety Stock lengkap
        if ($rop !== null && $safetyStock !== null) {
            if ($stok <= $safetyStock) {
                return 'kritis';
            }

            if ($stok <= $rop) {
                return 'menipis';
            }

            return 'aman';
        }

        // Jika hanya ROP yang tersedia
        if ($rop !== null) {
            if ($stok <= $rop) {
                return 'menipis';
            }

            return 'aman';
        }

        // Jika hanya Safety Stock yang tersedia
        if ($safetyStock !== null) {
            if ($stok <= $safetyStock) {
                return 'kritis';
            }

            return 'aman';
        }

        // Jika belum ada parameter pengendalian SS & ROP yang tersimpan
        return 'aman';
    }

    /**
     * Tentukan tipe notifikasi stok sesuai urutan prioritas:
     * 1. HABIS: Stok == 0 (Prioritas Tertinggi) -> 'stok_habis'
     * 2. KRITIS: 0 < Stok <= Safety Stock -> 'stok_kritis'
     * 3. MENIPIS: Safety Stock < Stok <= ROP -> 'stok_warning'
     * 4. AMAN: Stok > ROP -> 'stok_aman'
     *
     * @return string 'stok_habis'|'stok_kritis'|'stok_warning'|'stok_aman'
     */
    public function tentukanKondisi(int $stok, ?float $safetyStock = null, ?float $rop = null): string
    {
        $status = self::hitungStatus($stok, $safetyStock, $rop);

        return match ($status) {
            'habis' => 'stok_habis',
            'kritis' => 'stok_kritis',
            'menipis' => 'stok_warning',
            default => 'stok_aman',
        };
    }

    /**
     * Evaluasi semua barang aktif sekaligus.
     *
     * @return int Jumlah notifikasi yang dibuat/diperbarui
     */
    public function evaluasiSemua(): int
    {
        $barangs = Barang::where('is_active', true)->get();
        $count = 0;
        foreach ($barangs as $barang) {
            if ($this->evaluasiStok($barang) !== null) {
                $count++;
            }
        }

        return $count;
    }

    private function buatPesanHabis(Barang $b): string
    {
        return "Persediaan produk {$b->nama_barang} telah habis (0 {$b->satuan})! Segera lakukan pengadaan darurat untuk mengisi kembali stok fisik gudang.";
    }

    private function buatPesanKritis(Barang $b, int $stok, ?float $safetyStock): string
    {
        $ssFormatted = $safetyStock !== null ? number_format($safetyStock, 0) : '0';

        return "Stok produk {$b->nama_barang} tersisa {$stok} {$b->satuan}, telah mencapai atau di bawah batas Safety Stock ({$ssFormatted} {$b->satuan}). Segera lakukan tindakan pengadaan!";
    }

    private function buatPesanWarning(Barang $b, int $stok, ?float $rop): string
    {
        $ropFormatted = $rop !== null ? number_format($rop, 0) : '0';

        return "Stok produk {$b->nama_barang} tersisa {$stok} {$b->satuan}, telah mencapai atau di bawah Reorder Point ({$ropFormatted} {$b->satuan}). Disarankan untuk segera menjadwalkan pemesanan ulang.";
    }

    private function buatPesanAman(Barang $b, int $stok, ?float $rop): string
    {
        $threshold = $rop !== null
            ? 'Reorder Point ('.number_format($rop, 0)." {$b->satuan})"
            : 'batas aman ROP';

        return "Stok produk {$b->nama_barang} telah bertambah menjadi {$stok} {$b->satuan} dan kini berada di atas {$threshold}. Tingkat persediaan kembali aman.";
    }
}
