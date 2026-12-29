<?php

namespace Database\Factories;

use App\Models\JenisKoleksi;
use App\Models\Koleksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pembuat data Koleksi buatan, dipakai pengujian dan seeder kinerja 1.000 koleksi.
 *
 * @extends Factory<Koleksi>
 */
class KoleksiFactory extends Factory
{
    /**
     * Nilai bawaan setiap kolom.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->bothify('B#####'), // kode unik, tidak bentrok dengan K001-K012
            'judul' => ucfirst(fake()->words(3, true)), // judul acak tiga kata
            'pengarang' => fake()->name(),
            'penerbit' => fake()->company(),
            'tahun' => fake()->numberBetween(1990, (int) now()->year),
            'jenis_koleksi_id' => fn (): mixed => JenisKoleksi::query()->inRandomOrder()->value('id') // jenis yang sudah ada
                ?? JenisKoleksi::factory(), // tabel jenis masih kosong: buat jenis baru
            'stok' => fake()->numberBetween(1, 5),
        ];
    }
}
