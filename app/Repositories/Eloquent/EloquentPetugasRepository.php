<?php

namespace App\Repositories\Eloquent;

use App\Enums\Peran;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use App\Repositories\Interfaces\PetugasRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Implementasi akses data akun petugas dengan Eloquent dan MySQL.
 */
class EloquentPetugasRepository implements PetugasRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function daftar(): Collection
    {
        return User::query()
            ->whereIn('peran', [Peran::PETUGAS_UTAMA, Peran::PETUGAS]) // tanpa akun anggota
            ->orderBy('id') // petugas utama dibuat paling awal oleh seeder
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, ?User $petugas = null): User
    {
        if ($petugas === null) { // akun baru
            $petugas = new User;
            $petugas->peran = Peran::PETUGAS; // akun yang ditambahkan selalu berperan petugas (FR-27)
        }

        $petugas->nama = $data['nama'];
        $petugas->email = $data['email'];

        if (! empty($data['password'])) { // password hanya diganti jika diisi
            $petugas->password = $data['password']; // otomatis di-hash oleh cast "hashed"
        }

        $petugas->save(); // INSERT atau UPDATE users

        return $petugas;
    }

    /**
     * {@inheritDoc}
     */
    public function ubahStatus(User $petugas, bool $aktif): void
    {
        $petugas->aktif = $aktif; // true = aktif, false = nonaktif
        $petugas->save(); // UPDATE users
    }

    /**
     * {@inheritDoc}
     */
    public function hapus(User $petugas): void
    {
        $petugas->delete(); // DELETE users; FK RESTRICT tetap menolak jika ternyata pernah tercatat
    }

    /**
     * {@inheritDoc}
     */
    public function pernahTercatat(User $petugas): bool
    {
        return Peminjaman::query()->where('petugas_id', $petugas->id)->exists() // pernah mencatat peminjaman
            || DetailPeminjaman::query()->where('petugas_pengembalian_id', $petugas->id)->exists() // atau menerima pengembalian
            || RiwayatPeminjaman::query()->where('petugas_id', $petugas->id)->exists(); // atau mengubah/membatalkan peminjaman
    }
}
