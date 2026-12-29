<?php

namespace App\Enums;

/**
 * Peran pengguna aplikasi. Disimpan di kolom users.peran.
 */
enum Peran: string
{
    /** Pegawai perpustakaan yang mencatat peminjaman dan mengelola data. */
    case PETUGAS = 'petugas';

    /** Anggota perpustakaan yang membuka katalog. */
    case ANGGOTA = 'anggota';

    /**
     * Mengembalikan nama peran untuk ditampilkan.
     *
     * @return string Nama peran dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) { // pilih teks sesuai peran
            self::PETUGAS => 'Petugas',
            self::ANGGOTA => 'Anggota',
        };
    }
}
