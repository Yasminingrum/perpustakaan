<?php

namespace App\Repositories\Interfaces;

use App\Exceptions\PeminjamanTerkunciException;
use App\Exceptions\StokHabisException;
use App\Exceptions\SudahDikembalikanException;
use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\RiwayatPeminjaman;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data peminjaman dan pengembalian.
 * Service hanya mengenal interface ini, sehingga cara penyimpanan dapat diganti.
 */
interface PeminjamanRepositoryInterface
{
    /**
     * Mengambil daftar peminjaman dari yang terbaru, dengan pencarian anggota dan filter status opsional.
     *
     * @param  int  $perHalaman  Jumlah baris per halaman.
     * @param  array{cari?: string|null, status?: string|null}  $filter  Nomor atau nama anggota, dan status (dipinjam, terlambat, selesai).
     * @return LengthAwarePaginator<int, Peminjaman> Halaman daftar peminjaman.
     */
    public function daftar(int $perHalaman, array $filter = []): LengthAwarePaginator;

    /**
     * Menyimpan peminjaman dan seluruh detailnya dalam satu transaksi, setelah memeriksa stok.
     *
     * @param  array{anggota_id: int, petugas_id: int, tanggal_pinjam: string, tanggal_harus_kembali: string}  $data  Data peminjaman.
     * @param  list<int>  $koleksiIds  Id koleksi yang dipinjam.
     * @return Peminjaman Peminjaman yang tersimpan.
     *
     * @throws StokHabisException Jika salah satu koleksi habis.
     */
    public function simpan(array $data, array $koleksiIds): Peminjaman;

    /**
     * Mencatat pengembalian koleksi tertentu dari sebuah peminjaman.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang koleksinya dikembalikan.
     * @param  list<int>  $koleksiIds  Id koleksi yang dikembalikan.
     * @param  string  $tanggalKembali  Tanggal kembali (Y-m-d).
     * @param  int  $petugasId  Id petugas penerima.
     * @return Peminjaman Peminjaman yang sudah diperbarui.
     *
     * @throws SudahDikembalikanException Jika ada koleksi yang sudah dikembalikan.
     */
    public function kembalikan(Peminjaman $peminjaman, array $koleksiIds, string $tanggalKembali, int $petugasId): Peminjaman;

    /**
     * Memuat seluruh data untuk halaman rincian peminjaman.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang akan ditampilkan.
     * @return Peminjaman Peminjaman dengan relasi anggota, petugas, dan detail.
     */
    public function rincian(Peminjaman $peminjaman): Peminjaman;

    /**
     * Mengambil seluruh peminjaman milik seorang anggota, dari yang terbaru, beserta koleksinya.
     *
     * @param  Anggota  $anggota  Anggota pemilik peminjaman.
     * @return Collection<int, Peminjaman> Peminjaman dengan relasi detail.koleksi.
     */
    public function milikAnggota(Anggota $anggota): Collection;

    /**
     * Mengambil peminjaman terlambat, dari yang paling lama terlambat.
     *
     * Relasi detail hanya berisi koleksi yang belum kembali.
     *
     * @param  int  $batas  Jumlah paling banyak.
     * @return Collection<int, Peminjaman> Peminjaman terlambat.
     */
    public function terlambat(int $batas): Collection;

    /**
     * Menghitung angka ringkasan untuk dashboard petugas.
     *
     * @return array{eksemplar_dipinjam: int, peminjaman_terlambat: int} Jumlah eksemplar belum kembali dan peminjaman terlambat.
     */
    public function ringkasan(): array;

    /**
     * Menghitung transaksi peminjaman dan eksemplar yang dipinjam sejak tanggal tertentu.
     *
     * @param  string|null  $sejak  Tanggal awal (Y-m-d); null berarti semua waktu.
     * @return array{transaksi: int, eksemplar: int} Jumlah transaksi dan jumlah eksemplar.
     */
    public function jumlahSejak(?string $sejak): array;

    /**
     * Mengubah anggota, tanggal, dan koleksi peminjaman, lalu mencatatnya di riwayat; semuanya dalam satu transaksi.
     *
     * Hanya koleksi tambahan yang diperiksa stoknya. Jika tidak ada yang berubah, riwayat tidak dicatat.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang diubah.
     * @param  array{anggota_id: int, tanggal_pinjam: string, tanggal_harus_kembali: string}  $data  Data baru.
     * @param  list<int>  $koleksiIds  Seluruh koleksi sesudah diubah.
     * @param  int  $petugasId  Petugas yang mengubah.
     * @param  string  $alasan  Alasan perubahan.
     * @return bool True jika ada perubahan yang disimpan.
     *
     * @throws PeminjamanTerkunciException Jika sudah ada koleksi yang dikembalikan.
     * @throws StokHabisException Jika koleksi tambahan habis.
     */
    public function ubah(Peminjaman $peminjaman, array $data, array $koleksiIds, int $petugasId, string $alasan): bool;

    /**
     * Menghapus peminjaman beserta detailnya, lalu mencatat isinya di riwayat; dalam satu transaksi.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang dibatalkan.
     * @param  int  $petugasId  Petugas yang membatalkan.
     * @param  string  $alasan  Alasan pembatalan.
     *
     * @throws PeminjamanTerkunciException Jika sudah ada koleksi yang dikembalikan.
     */
    public function batalkan(Peminjaman $peminjaman, int $petugasId, string $alasan): void;

    /**
     * Riwayat perubahan satu peminjaman, dari yang terbaru.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang dilihat.
     * @return Collection<int, RiwayatPeminjaman> Riwayat beserta petugasnya.
     */
    public function riwayat(Peminjaman $peminjaman): Collection;

    /**
     * Seluruh riwayat perubahan dan pembatalan, dari yang terbaru.
     *
     * @param  int  $perHalaman  Jumlah baris per halaman.
     * @return LengthAwarePaginator<int, RiwayatPeminjaman> Halaman riwayat.
     */
    public function semuaRiwayat(int $perHalaman): LengthAwarePaginator;
}
