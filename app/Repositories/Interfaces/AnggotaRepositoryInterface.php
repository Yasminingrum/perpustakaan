<?php

namespace App\Repositories\Interfaces;

use App\Models\Anggota;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data anggota beserta akunnya.
 */
interface AnggotaRepositoryInterface
{
    /**
     * Mengambil anggota per halaman, diurutkan menurut nomor anggota.
     *
     * @param  int  $perHalaman  Jumlah anggota per halaman.
     * @return LengthAwarePaginator<int, Anggota> Halaman anggota.
     */
    public function daftar(int $perHalaman): LengthAwarePaginator;

    /**
     * Mencari anggota menurut nomor atau nama, beserta jumlah peminjaman berjalan dan terlambat.
     *
     * Anggota yang nomornya sama persis dengan kata kunci tampil paling atas.
     *
     * @param  string  $kata  Kata kunci nomor atau nama.
     * @param  int  $batas  Jumlah hasil paling banyak.
     * @return Collection<int, Anggota> Anggota dengan peminjaman_berjalan_count dan peminjaman_terlambat_count.
     */
    public function cari(string $kata, int $batas): Collection;

    /**
     * Mengambil satu anggota menurut id beserta jumlah peminjaman berjalan dan terlambat.
     *
     * @param  int  $id  Id anggota.
     * @return Anggota|null Anggota yang ditemukan, atau null.
     */
    public function temukan(int $id): ?Anggota;

    /**
     * Menghitung seluruh anggota.
     *
     * @return int Jumlah anggota.
     */
    public function jumlah(): int;

    /**
     * Menyimpan anggota dan akunnya dalam satu transaksi.
     *
     * @param  array{nomor_anggota: string, nama: string, alamat?: string|null, telepon?: string|null, email: string, password?: string|null}  $data  Data anggota dan akun.
     * @param  Anggota|null  $anggota  Anggota yang diubah; null untuk anggota baru.
     * @return Anggota Anggota yang tersimpan.
     */
    public function simpan(array $data, ?Anggota $anggota = null): Anggota;

    /**
     * Menghapus anggota beserta akunnya dalam satu transaksi.
     *
     * @param  Anggota  $anggota  Anggota yang dihapus.
     */
    public function hapus(Anggota $anggota): void;

    /**
     * Memeriksa apakah anggota memiliki catatan peminjaman.
     *
     * @param  Anggota  $anggota  Anggota yang diperiksa.
     * @return bool True jika pernah meminjam.
     */
    public function pernahMeminjam(Anggota $anggota): bool;
}
