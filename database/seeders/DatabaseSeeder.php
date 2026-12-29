<?php

namespace Database\Seeders;

use App\Enums\JenisKoleksi;
use App\Enums\Peran;
use App\Models\Anggota;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal sesuai BAB 10.3 dokumen desain. Semua nama dan email adalah data buatan.
 *
 * Password semua akun: password123
 */
class DatabaseSeeder extends Seeder
{
    /** Password akun uji. */
    public const PASSWORD = 'password123';

    /**
     * Mengisi basis data dengan data uji.
     */
    public function run(): void
    {
        $petugas = User::query()->create([ // akun petugas disiapkan lewat seeder (BAB 1.3)
            'nama' => 'Petugas Uji',
            'email' => 'petugas@perpus.test',
            'password' => self::PASSWORD,
            'peran' => Peran::PETUGAS,
        ]);

        $daftarAnggota = [ // [nomor, nama, email]
            ['A001', 'Anggota Uji Satu', 'anggota1@perpus.test'],
            ['A002', 'Anggota Uji Dua', 'anggota2@perpus.test'],
            ['A003', 'Anggota Uji Tiga', 'anggota3@perpus.test'],
        ];

        $anggota = []; // [nomor => Anggota]

        foreach ($daftarAnggota as [$nomor, $nama, $email]) { // buat akun dan data anggota
            $akun = User::query()->create([
                'nama' => $nama,
                'email' => $email,
                'password' => self::PASSWORD,
                'peran' => Peran::ANGGOTA,
            ]);

            $anggota[$nomor] = Anggota::query()->create([
                'user_id' => $akun->id,
                'nomor_anggota' => $nomor,
                'nama' => $nama,
            ]);
        }

        $daftarKoleksi = [ // [kode, judul, pengarang, tahun, jenis, stok]
            ['K001', 'Dasar Pemrograman', 'Pengarang Uji A', 2021, JenisKoleksi::BUKU, 3],
            ['K002', 'Pengantar Basis Data', 'Pengarang Uji B', 2020, JenisKoleksi::BUKU, 2],
            ['K003', 'Jurnal Teknologi Uji', 'Pengarang Uji C', 2024, JenisKoleksi::JURNAL, 1],
            ['K004', 'Basis Data Lanjut', 'Pengarang Uji B', 2023, JenisKoleksi::BUKU, 2],
            ['K005', 'Algoritma dan Struktur Data', 'Pengarang Uji A', 2022, JenisKoleksi::BUKU, 2],
            ['K006', 'Pemrograman Web', 'Pengarang Uji D', 2023, JenisKoleksi::BUKU, 1],
            ['K007', 'Jaringan Komputer', 'Pengarang Uji D', 2019, JenisKoleksi::BUKU, 1],
            ['K008', 'Majalah Sains Uji', 'Pengarang Uji C', 2025, JenisKoleksi::MAJALAH, 1],
            ['K009', 'Rekayasa Perangkat Lunak', 'Pengarang Uji E', 2021, JenisKoleksi::BUKU, 2],
            ['K010', 'Kamus Istilah Komputer', 'Pengarang Uji E', 2018, JenisKoleksi::REFERENSI, 1],
            ['K011', 'Sistem Operasi', 'Pengarang Uji F', 2022, JenisKoleksi::BUKU, 10],
            ['K012', 'Statistika Dasar', 'Pengarang Uji F', 2020, JenisKoleksi::BUKU, 1],
        ];

        $koleksi = []; // [kode => Koleksi]

        foreach ($daftarKoleksi as [$kode, $judul, $pengarang, $tahun, $jenis, $stok]) { // buat 12 koleksi
            $koleksi[$kode] = Koleksi::query()->create([
                'kode' => $kode,
                'judul' => $judul,
                'pengarang' => $pengarang,
                'penerbit' => 'Penerbit Uji', // penerbit semua koleksi
                'tahun' => $tahun,
                'jenis' => $jenis,
                'stok' => $stok,
            ]);
        }

        $pinjam1 = Peminjaman::query()->create([ // A001 meminjam K001 dan K002
            'anggota_id' => $anggota['A001']->id,
            'petugas_id' => $petugas->id,
            'tanggal_pinjam' => '2026-01-05',
            'tanggal_harus_kembali' => '2026-01-12',
        ]);
        $pinjam1->koleksi()->attach([$koleksi['K001']->id, $koleksi['K002']->id]); // belum kembali

        $pinjam2 = Peminjaman::query()->create([ // A002 meminjam K003
            'anggota_id' => $anggota['A002']->id,
            'petugas_id' => $petugas->id,
            'tanggal_pinjam' => '2026-01-02',
            'tanggal_harus_kembali' => '2026-01-09',
        ]);
        $pinjam2->koleksi()->attach($koleksi['K003']->id); // K003 menjadi habis
    }
}
