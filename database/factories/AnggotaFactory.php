<?php

namespace Database\Factories;

use App\Models\Anggota;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pembuat data Anggota buatan beserta akunnya.
 *
 * @extends Factory<Anggota>
 */
class AnggotaFactory extends Factory
{
    /**
     * Nilai bawaan setiap kolom.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), // buat akun anggota baru
            'nomor_anggota' => fake()->unique()->bothify('A####'), // contoh: A1234
            'nama' => fake()->name(),
            'alamat' => fake()->address(),
            'telepon' => fake()->numerify('08##########'), // diawali 0
        ];
    }
}
