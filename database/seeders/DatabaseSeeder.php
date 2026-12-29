<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Mengisi data awal yang sama dengan data uji di laporan (BAB 10).
 */
class DatabaseSeeder extends Seeder
{
    /** Password semua akun uji (BAB 10.3), juga dipakai tombol isi cepat di halaman login. */
    public const PASSWORD = 'password';

    /**
     * Menyimpan seluruh data awal dalam satu transaksi.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $waktu = ['created_at' => now(), 'updated_at' => now()];
            $password = Hash::make(self::PASSWORD); // password semua akun uji adalah "password"

            foreach ([
                [1, 'Petugas Utama Uji', 'utama', 'petugas_utama'],
                [2, 'Petugas Uji', 'petugas', 'petugas'],
                [3, 'Petugas Uji Dua', 'petugas2', 'petugas'],
                [4, 'Anggota Uji Satu', 'anggota1', 'anggota'],
                [5, 'Anggota Uji Dua', 'anggota2', 'anggota'],
                [6, 'Anggota Uji Tiga', 'anggota3', 'anggota'],
            ] as [$id, $nama, $email, $peran]) {
                DB::table('users')->insert([
                    'id' => $id, 'nama' => $nama, 'email' => "{$email}@perpus.test",
                    'password' => $password, 'peran' => $peran, ...$waktu,
                ]);
            }

            foreach ([
                [1, 4, 'A001', 'Anggota Uji Satu'],
                [2, 5, 'A002', 'Anggota Uji Dua'],
                [3, 6, 'A003', 'Anggota Uji Tiga'],
            ] as [$id, $userId, $nomor, $nama]) {
                DB::table('anggota')->insert([
                    'id' => $id, 'user_id' => $userId, 'nomor_anggota' => $nomor, 'nama' => $nama, ...$waktu,
                ]);
            }

            foreach (['Buku', 'Majalah', 'Jurnal', 'Referensi'] as $urutan => $nama) {
                DB::table('jenis_koleksi')->insert(['id' => $urutan + 1, 'nama' => $nama, ...$waktu]);
            }

            // Kode, judul, pengarang, tahun, jenis, stok
            foreach ([
                ['K001', 'Dasar Pemrograman', 'Pengarang Uji A', 2021, 1, 3],
                ['K002', 'Pengantar Basis Data', 'Pengarang Uji B', 2020, 1, 2],
                ['K003', 'Jurnal Teknologi Uji', 'Pengarang Uji C', 2024, 3, 1],
                ['K004', 'Basis Data Lanjut', 'Pengarang Uji B', 2023, 1, 2],
                ['K005', 'Algoritma dan Struktur Data', 'Pengarang Uji A', 2022, 1, 2],
                ['K006', 'Pemrograman Web', 'Pengarang Uji D', 2023, 1, 1],
                ['K007', 'Jaringan Komputer', 'Pengarang Uji D', 2019, 1, 1],
                ['K008', 'Majalah Sains Uji', 'Pengarang Uji C', 2025, 2, 1],
                ['K009', 'Rekayasa Perangkat Lunak', 'Pengarang Uji E', 2021, 1, 2],
                ['K010', 'Kamus Istilah Komputer', 'Pengarang Uji E', 2018, 4, 1],
                ['K011', 'Sistem Operasi', 'Pengarang Uji F', 2022, 1, 10],
                ['K012', 'Statistika Dasar', 'Pengarang Uji F', 2020, 1, 1],
            ] as $urutan => [$kode, $judul, $pengarang, $tahun, $jenis, $stok]) {
                DB::table('koleksi')->insert([
                    'id' => $urutan + 1, 'kode' => $kode, 'judul' => $judul, 'pengarang' => $pengarang,
                    'penerbit' => 'Penerbit Uji', 'tahun' => $tahun, 'jenis_koleksi_id' => $jenis,
                    'stok' => $stok, ...$waktu,
                ]);
            }

            DB::table('peminjaman')->insert([
                ['id' => 1, 'anggota_id' => 1, 'petugas_id' => 2, 'tanggal_pinjam' => '2026-01-05', 'tanggal_harus_kembali' => '2026-01-12', ...$waktu],
                ['id' => 2, 'anggota_id' => 2, 'petugas_id' => 2, 'tanggal_pinjam' => '2026-01-02', 'tanggal_harus_kembali' => '2026-01-09', ...$waktu],
            ]);
            DB::table('detail_peminjaman')->insert([
                ['peminjaman_id' => 1, 'koleksi_id' => 1, ...$waktu],
                ['peminjaman_id' => 1, 'koleksi_id' => 2, ...$waktu],
                ['peminjaman_id' => 2, 'koleksi_id' => 3, ...$waktu],
            ]);
        });
    }
}
