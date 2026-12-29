<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Class dasar semua pengujian, berisi bantuan login dengan akun data uji.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * Basis data pengujian selalu berisi data uji BAB 10.3 (seeder dijalankan sekali saat migrasi).
     */
    protected bool $seed = true;

    /**
     * Login sebagai Petugas Uji dari seeder.
     *
     * @return User Akun petugas.
     */
    protected function loginPetugas(): User
    {
        $petugas = User::query()->where('email', 'petugas@perpus.test')->firstOrFail(); // akun dari seeder
        $this->actingAs($petugas); // jadikan pengguna yang sedang login

        return $petugas;
    }

    /**
     * Login sebagai Petugas Utama dari seeder.
     *
     * @return User Akun petugas utama.
     */
    protected function loginPetugasUtama(): User
    {
        $utama = User::query()->where('email', 'utama@perpus.test')->firstOrFail(); // akun dari seeder
        $this->actingAs($utama);

        return $utama;
    }

    /**
     * Login sebagai anggota dari seeder.
     *
     * @param  string  $email  Email anggota, bawaan anggota1@perpus.test.
     * @return User Akun anggota.
     */
    protected function loginAnggota(string $email = 'anggota1@perpus.test'): User
    {
        $anggota = User::query()->where('email', $email)->firstOrFail(); // akun dari seeder
        $this->actingAs($anggota);

        return $anggota;
    }

    /**
     * Lokasi berkas data uji di tests/Fixtures.
     *
     * @param  string  $nama  Nama berkas.
     * @return string Lokasi lengkap berkas.
     */
    protected function berkasUji(string $nama): string
    {
        return __DIR__.'/Fixtures/'.$nama;
    }
}
