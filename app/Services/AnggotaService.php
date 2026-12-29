<?php

namespace App\Services;

use App\Exceptions\DataMasihDipakaiException;
use App\Models\Anggota;
use App\Repositories\Interfaces\AnggotaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Aturan bisnis pengelolaan anggota beserta akunnya.
 */
class AnggotaService
{
    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  AnggotaRepositoryInterface  $repositori  Akses data anggota.
     */
    public function __construct(private AnggotaRepositoryInterface $repositori) {}

    /**
     * Mengambil anggota per halaman.
     *
     * @param  int  $perHalaman  Jumlah anggota per halaman.
     * @return LengthAwarePaginator<int, Anggota> Halaman anggota.
     */
    public function daftar(int $perHalaman = 10): LengthAwarePaginator
    {
        return $this->repositori->daftar($perHalaman); // teruskan ke repository
    }

    /**
     * Mencari anggota menurut nomor atau nama untuk form peminjaman.
     *
     * @param  string  $kata  Kata kunci nomor atau nama.
     * @param  int  $batas  Jumlah hasil paling banyak.
     * @return Collection<int, Anggota> Anggota beserta jumlah peminjaman berjalan dan terlambat.
     */
    public function cari(string $kata, int $batas = 10): Collection
    {
        return trim($kata) === '' ? collect() : $this->repositori->cari($kata, $batas); // kata kosong: tidak mencari
    }

    /**
     * Mengambil satu anggota menurut id, misalnya untuk mengisi ulang form yang dikembalikan.
     *
     * @param  int  $id  Id anggota.
     * @return Anggota|null Anggota yang ditemukan, atau null.
     */
    public function temukan(int $id): ?Anggota
    {
        return $this->repositori->temukan($id); // teruskan ke repository
    }

    /**
     * Menambah atau mengubah anggota dan akunnya dalam satu transaksi (FR-20).
     *
     * @param  array{nomor_anggota: string, nama: string, alamat?: string|null, telepon?: string|null, email: string, password?: string|null}  $data  Data yang sudah lolos validasi.
     * @param  Anggota|null  $anggota  Anggota yang diubah; null untuk anggota baru.
     * @return Anggota Anggota yang tersimpan.
     */
    public function simpan(array $data, ?Anggota $anggota = null): Anggota
    {
        return $this->repositori->simpan($data, $anggota); // repository menjalankan transaksi
    }

    /**
     * Menghapus anggota yang belum pernah meminjam beserta akunnya (FR-22).
     *
     * @param  Anggota  $anggota  Anggota yang dihapus.
     *
     * @throws DataMasihDipakaiException Jika anggota memiliki catatan peminjaman.
     */
    public function hapus(Anggota $anggota): void
    {
        if ($this->repositori->pernahMeminjam($anggota)) { // tanyakan ke repository
            throw new DataMasihDipakaiException('Anggota tidak dapat dihapus karena memiliki catatan peminjaman.');
        }

        $this->repositori->hapus($anggota); // DELETE anggota dan akunnya
    }
}
