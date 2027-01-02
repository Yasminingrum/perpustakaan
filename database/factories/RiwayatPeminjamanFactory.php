<?php

namespace Database\Factories;

use App\Enums\AksiRiwayat;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pembuat data RiwayatPeminjaman buatan untuk pengujian.
 *
 * @extends Factory<RiwayatPeminjaman>
 */
class RiwayatPeminjamanFactory extends Factory
{
    /**
     * Nilai bawaan setiap kolom: perubahan tanggal pinjam satu hari lebih awal.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isi = [
            'anggota' => 'A001 – Anggota Uji Satu',
            'tanggal_pinjam' => '05/01/2026',
            'tanggal_harus_kembali' => '12/01/2026',
            'koleksi' => ['K001 – Dasar Pemrograman'],
        ];

        return [
            'peminjaman_id' => fake()->numberBetween(1000, 9999), // tidak harus ada di tabel peminjaman
            'petugas_id' => User::factory()->petugas(),
            'aksi' => AksiRiwayat::UBAH,
            'alasan' => 'Salah input tanggal.',
            'sebelum' => $isi,
            'sesudah' => [...$isi, 'tanggal_pinjam' => '04/01/2026', 'tanggal_harus_kembali' => '11/01/2026'],
        ];
    }
}
