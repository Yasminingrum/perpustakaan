<?php

namespace Database\Factories;

use App\Models\JenisKoleksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pembuat data JenisKoleksi buatan untuk pengujian.
 *
 * @extends Factory<JenisKoleksi>
 */
class JenisKoleksiFactory extends Factory
{
    /**
     * Nilai bawaan setiap kolom.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Jenis '.fake()->unique()->numerify('####'), // nama unik, tidak bentrok dengan jenis awal
        ];
    }
}
