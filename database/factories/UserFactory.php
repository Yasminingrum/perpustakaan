<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Pembuat data User buatan untuk pengujian.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Password yang sedang dipakai factory, di-hash sekali saja.
     */
    protected static ?string $password;

    /**
     * Nilai bawaan setiap kolom.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(), // nama acak
            'email' => fake()->unique()->safeEmail(), // email acak yang unik
            'password' => static::$password ??= Hash::make('password'), // password bawaan: password
            'peran' => Peran::ANGGOTA, // bawaan akun anggota
            'aktif' => true, // akun bawaan aktif
        ];
    }

    /**
     * Mengubah akun menjadi akun petugas.
     */
    public function petugas(): static
    {
        return $this->state(fn (): array => ['peran' => Peran::PETUGAS]); // peran petugas
    }

    /**
     * Mengubah akun menjadi akun petugas utama.
     */
    public function petugasUtama(): static
    {
        return $this->state(fn (): array => ['peran' => Peran::PETUGAS_UTAMA]); // peran petugas utama
    }

    /**
     * Mengubah akun menjadi akun nonaktif.
     */
    public function nonaktif(): static
    {
        return $this->state(fn (): array => ['aktif' => false]); // tidak dapat login
    }
}
