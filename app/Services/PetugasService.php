<?php

namespace App\Services;

use App\Exceptions\DataMasihDipakaiException;
use App\Models\User;
use App\Repositories\Interfaces\PetugasRepositoryInterface;
use DomainException;
use Illuminate\Support\Collection;

/**
 * Aturan bisnis pengelolaan akun petugas oleh petugas utama (FR-27, FR-28, FR-29).
 */
class PetugasService
{
    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  PetugasRepositoryInterface  $repositori  Akses data akun petugas.
     */
    public function __construct(private PetugasRepositoryInterface $repositori) {}

    /**
     * Mengambil seluruh akun petugas dan petugas utama.
     *
     * @return Collection<int, User> Akun petugas.
     */
    public function daftar(): Collection
    {
        return $this->repositori->daftar(); // teruskan ke repository
    }

    /**
     * Menambah akun petugas baru atau mengubah akun yang ada.
     *
     * @param  array<string, mixed>  $data  Data yang sudah lolos validasi (nama, email, password).
     * @param  User|null  $petugas  Akun yang diubah; null untuk akun baru.
     * @return User Akun yang tersimpan.
     */
    public function simpan(array $data, ?User $petugas = null): User
    {
        return $this->repositori->simpan($data, $petugas); // password di-hash oleh cast model
    }

    /**
     * Mengaktifkan akun nonaktif atau menonaktifkan akun aktif (FR-28).
     *
     * @param  User  $petugas  Akun yang diubah statusnya.
     * @param  User  $pengguna  Petugas utama yang sedang login.
     * @return User Akun dengan status baru.
     *
     * @throws DomainException Jika petugas utama menonaktifkan akunnya sendiri.
     */
    public function ubahStatus(User $petugas, User $pengguna): User
    {
        if ($petugas->is($pengguna)) { // akun sendiri tidak boleh dinonaktifkan
            throw new DomainException('Akun sendiri tidak dapat dinonaktifkan.');
        }

        $this->repositori->ubahStatus($petugas, ! $petugas->aktif); // balik status

        return $petugas;
    }

    /**
     * Menghapus akun petugas yang belum pernah mencatat transaksi (FR-29).
     *
     * @param  User  $petugas  Akun yang dihapus.
     * @param  User  $pengguna  Petugas utama yang sedang login.
     *
     * @throws DomainException Jika petugas utama menghapus akunnya sendiri.
     * @throws DataMasihDipakaiException Jika akun sudah tercatat di peminjaman atau pengembalian.
     */
    public function hapus(User $petugas, User $pengguna): void
    {
        if ($petugas->is($pengguna)) { // akun sendiri tidak boleh dihapus
            throw new DomainException('Akun sendiri tidak dapat dihapus.');
        }

        if ($this->repositori->pernahTercatat($petugas)) { // riwayat transaksi harus tetap utuh
            throw new DataMasihDipakaiException('Akun tidak dapat dihapus karena tercatat di transaksi. Nonaktifkan akun ini sebagai gantinya.');
        }

        $this->repositori->hapus($petugas); // DELETE akun
    }
}
