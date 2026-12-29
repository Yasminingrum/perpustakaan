<?php

namespace App\Repositories\Interfaces;

use App\Models\Koleksi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data koleksi.
 */
interface KoleksiRepositoryInterface
{
    /**
     * Mengambil koleksi per halaman, diurutkan menurut judul, beserta jumlah dipinjam.
     *
     * @param  string|null  $cari  Kata kunci judul atau pengarang; kosong berarti semua.
     * @param  int  $perHalaman  Jumlah koleksi per halaman.
     * @return LengthAwarePaginator<int, Koleksi> Halaman koleksi.
     */
    public function daftar(?string $cari, int $perHalaman): LengthAwarePaginator;

    /**
     * Mengambil seluruh koleksi, diurutkan menurut judul, beserta jumlah dipinjam.
     *
     * @return Collection<int, Koleksi> Seluruh koleksi.
     */
    public function semua(): Collection;

    /**
     * Mencari koleksi berdasarkan kode.
     *
     * @param  string  $kode  Kode koleksi.
     * @return Koleksi|null Koleksi yang ditemukan, atau null.
     */
    public function cariKode(string $kode): ?Koleksi;

    /**
     * Menambah koleksi baru atau mengubah koleksi yang ada.
     *
     * @param  array<string, mixed>  $data  Data kolom koleksi.
     * @param  Koleksi|null  $koleksi  Koleksi yang diubah; null untuk koleksi baru.
     * @return Koleksi Koleksi yang tersimpan.
     */
    public function simpan(array $data, ?Koleksi $koleksi = null): Koleksi;

    /**
     * Menghapus koleksi.
     *
     * @param  Koleksi  $koleksi  Koleksi yang dihapus.
     */
    public function hapus(Koleksi $koleksi): void;

    /**
     * Memeriksa apakah koleksi pernah tercatat di peminjaman.
     *
     * @param  Koleksi  $koleksi  Koleksi yang diperiksa.
     * @return bool True jika pernah dipinjam.
     */
    public function pernahDipinjam(Koleksi $koleksi): bool;

    /**
     * Menghitung eksemplar koleksi yang sedang dipinjam (belum kembali).
     *
     * @param  Koleksi  $koleksi  Koleksi yang diperiksa.
     * @return int Jumlah eksemplar yang belum kembali.
     */
    public function jumlahDipinjam(Koleksi $koleksi): int;
}
