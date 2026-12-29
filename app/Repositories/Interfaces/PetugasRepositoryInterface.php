<?php

namespace App\Repositories\Interfaces;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data akun petugas.
 */
interface PetugasRepositoryInterface
{
    /**
     * Mengambil seluruh akun petugas utama dan petugas, dari yang paling awal dibuat.
     *
     * @return Collection<int, User> Seluruh akun petugas.
     */
    public function daftar(): Collection;

    /**
     * Menambah akun petugas baru atau mengubah akun yang ada. Akun baru selalu berperan petugas.
     *
     * @param  array{nama: string, email: string, password?: string|null}  $data  Data akun.
     * @param  User|null  $petugas  Akun yang diubah; null untuk akun baru.
     * @return User Akun yang tersimpan.
     */
    public function simpan(array $data, ?User $petugas = null): User;

    /**
     * Mengaktifkan atau menonaktifkan akun.
     *
     * @param  User  $petugas  Akun yang diubah.
     * @param  bool  $aktif  True untuk mengaktifkan, false untuk menonaktifkan.
     */
    public function ubahStatus(User $petugas, bool $aktif): void;

    /**
     * Menghapus akun petugas.
     *
     * @param  User  $petugas  Akun yang dihapus.
     */
    public function hapus(User $petugas): void;

    /**
     * Memeriksa apakah akun pernah mencatat peminjaman atau menerima pengembalian.
     *
     * @param  User  $petugas  Akun yang diperiksa.
     * @return bool True jika namanya tercatat di peminjaman atau detail_peminjaman.
     */
    public function pernahTercatat(User $petugas): bool;
}
