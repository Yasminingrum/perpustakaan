<?php

namespace App\Repositories\Eloquent;

use App\Enums\Peran;
use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\User;
use App\Repositories\Interfaces\AnggotaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi akses data anggota dan akunnya dengan Eloquent dan MySQL.
 */
class EloquentAnggotaRepository implements AnggotaRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function daftar(int $perHalaman): LengthAwarePaginator
    {
        return Anggota::query()
            ->with('user') // muat akun sekaligus untuk menampilkan email
            ->orderBy('nomor_anggota') // urut menurut nomor anggota
            ->paginate($perHalaman);
    }

    /**
     * {@inheritDoc}
     */
    public function semua(): Collection
    {
        return Anggota::query()->orderBy('nomor_anggota')->get()->toBase(); // seluruh anggota untuk pilihan
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, ?Anggota $anggota = null): Anggota
    {
        return DB::transaction(function () use ($data, $anggota): Anggota { // akun dan anggota tersimpan bersama
            $user = $anggota !== null ? $anggota->user : new User; // akun lama atau akun baru
            $user->nama = $data['nama']; // nama akun sama dengan nama anggota
            $user->email = $data['email']; // email login
            $user->peran = Peran::ANGGOTA; // akun dari menu anggota selalu berperan anggota

            if (! empty($data['password'])) { // password hanya diganti jika diisi
                $user->password = $data['password']; // otomatis di-hash oleh cast "hashed"
            }

            $user->save(); // INSERT atau UPDATE users

            $anggota ??= new Anggota; // anggota baru jika tidak diberikan
            $anggota->fill([
                'user_id' => $user->id, // hubungkan ke akun
                'nomor_anggota' => $data['nomor_anggota'],
                'nama' => $data['nama'],
                'alamat' => $data['alamat'] ?? null,
                'telepon' => $data['telepon'] ?? null,
            ]);
            $anggota->save(); // INSERT atau UPDATE anggota

            return $anggota->setRelation('user', $user); // kembalikan beserta akunnya
        });
    }

    /**
     * {@inheritDoc}
     */
    public function hapus(Anggota $anggota): void
    {
        DB::transaction(function () use ($anggota): void { // anggota dan akun terhapus bersama
            $user = $anggota->user; // simpan akun sebelum anggota dihapus
            $anggota->delete(); // DELETE anggota lebih dulu karena FK ke users
            $user->delete(); // DELETE akun sehingga tidak dapat login lagi
        });
    }

    /**
     * {@inheritDoc}
     */
    public function pernahMeminjam(Anggota $anggota): bool
    {
        return Peminjaman::query()->where('anggota_id', $anggota->id)->exists(); // SELECT EXISTS
    }
}
