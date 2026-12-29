<?php

namespace Database\Factories;

use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pembuat data Peminjaman buatan (tanpa detail koleksi).
 *
 * @extends Factory<Peminjaman>
 */
class PeminjamanFactory extends Factory
{
    /**
     * Nilai bawaan setiap kolom. Tanggal harus kembali selalu tanggal pinjam + 7 hari.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggalPinjam = now()->startOfDay(); // bawaan hari ini

        return [
            'anggota_id' => Anggota::factory(),
            'petugas_id' => User::factory()->petugas(),
            'tanggal_pinjam' => $tanggalPinjam->toDateString(),
            'tanggal_harus_kembali' => $tanggalPinjam->addDays(Peminjaman::LAMA_PINJAM)->toDateString(),
        ];
    }

    /**
     * Mengatur tanggal pinjam beserta tanggal harus kembalinya.
     *
     * @param  string  $tanggal  Tanggal pinjam (Y-m-d).
     */
    public function dipinjamPada(string $tanggal): static
    {
        return $this->state(fn (): array => [
            'tanggal_pinjam' => $tanggal,
            'tanggal_harus_kembali' => now()->parse($tanggal)->addDays(Peminjaman::LAMA_PINJAM)->toDateString(),
        ]);
    }
}
