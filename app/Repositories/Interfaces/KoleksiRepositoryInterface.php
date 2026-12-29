<?php

namespace App\Repositories\Interfaces;

use App\Models\Anggota;
use App\Models\Koleksi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data koleksi.
 */
interface KoleksiRepositoryInterface
{
    /**
     * Mengambil koleksi per halaman, diurutkan menurut judul, beserta jenis dan jumlah dipinjam.
     *
     * Semua syarat yang diisi harus terpenuhi sekaligus. Tanpa syarat, seluruh koleksi tampil (FR-06).
     *
     * @param  array{cari?: string|null, jenis?: int|null, tahun?: int|null, ketersediaan?: string|null}  $filter  Kata kunci dan filter.
     * @param  int  $perHalaman  Jumlah koleksi per halaman.
     * @return LengthAwarePaginator<int, Koleksi> Halaman koleksi.
     */
    public function daftar(array $filter, int $perHalaman): LengthAwarePaginator;

    /**
     * Mengambil seluruh koleksi, diurutkan menurut judul, beserta jenis dan jumlah dipinjam.
     *
     * @return Collection<int, Koleksi> Seluruh koleksi.
     */
    public function semua(): Collection;

    /**
     * Menghitung seluruh koleksi.
     *
     * @return int Jumlah koleksi.
     */
    public function jumlah(): int;

    /**
     * Mengambil tahun terbit yang ada di koleksi, dari yang terbaru, untuk pilihan filter.
     *
     * @return list<int> Daftar tahun.
     */
    public function daftarTahun(): array;

    /**
     * Koleksi yang paling sering dipinjam, masih tersedia, dan belum pernah dipinjam anggota itu (BAB 7.4).
     *
     * @param  Anggota  $anggota  Anggota yang diberi rekomendasi.
     * @param  int  $batas  Jumlah paling banyak.
     * @return Collection<int, Koleksi> Koleksi terurut dari yang paling sering dipinjam, lalu judul.
     */
    public function terpopuler(Anggota $anggota, int $batas): Collection;

    /**
     * Koleksi terbaru yang masih tersedia dan belum pernah dipinjam anggota itu.
     *
     * @param  Anggota  $anggota  Anggota yang diberi rekomendasi.
     * @param  int  $batas  Jumlah paling banyak.
     * @return Collection<int, Koleksi> Koleksi dari yang paling baru ditambahkan.
     */
    public function terbaru(Anggota $anggota, int $batas): Collection;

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

    /**
     * Mencari koleksi menurut kode, judul, atau pengarang untuk form peminjaman.
     *
     * Koleksi yang kodenya sama persis dengan kata kunci tampil paling atas (hasil scan barcode).
     *
     * @param  string  $kata  Kata kunci.
     * @param  int  $batas  Jumlah hasil paling banyak.
     * @return Collection<int, Koleksi> Koleksi beserta jumlah dipinjam.
     */
    public function cari(string $kata, int $batas): Collection;

    /**
     * Mengambil beberapa koleksi menurut id, dengan urutan sama seperti daftar id.
     *
     * @param  list<int>  $ids  Id koleksi.
     * @return Collection<int, Koleksi> Koleksi yang ditemukan beserta jumlah dipinjam.
     */
    public function temukanBanyak(array $ids): Collection;

    /**
     * Menjumlahkan stok seluruh koleksi.
     *
     * @return int Jumlah eksemplar.
     */
    public function totalEksemplar(): int;

    /**
     * Koleksi yang paling sering dipinjam sejak tanggal tertentu, untuk laporan.
     *
     * @param  int  $batas  Jumlah paling banyak.
     * @param  string|null  $sejak  Tanggal awal (Y-m-d); null berarti semua waktu.
     * @return Collection<int, Koleksi> Koleksi dengan total_dipinjam, dari yang terbanyak.
     */
    public function palingSeringDipinjam(int $batas, ?string $sejak): Collection;
}
