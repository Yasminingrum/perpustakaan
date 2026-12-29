<?php

namespace Database\Seeders;

use App\Models\Koleksi;
use Illuminate\Database\Seeder;

/**
 * Seeder terpisah untuk uji kinerja: mengisi 1.000 koleksi buatan (RNF-01, TC-75).
 *
 * Jalankan dengan: php artisan db:seed --class=KoleksiKinerjaSeeder
 */
class KoleksiKinerjaSeeder extends Seeder
{
    /** Jumlah koleksi buatan. */
    public const JUMLAH = 1000;

    /**
     * Mengisi koleksi buatan.
     */
    public function run(): void
    {
        Koleksi::factory()->count(self::JUMLAH)->create(); // 1.000 baris koleksi
    }
}
