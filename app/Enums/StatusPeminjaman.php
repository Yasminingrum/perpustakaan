<?php

namespace App\Enums;

/**
 * Status sebuah peminjaman (BAB 7.4 dokumen desain).
 */
enum StatusPeminjaman: string
{
    /** Masih ada koleksi yang belum kembali dan belum melewati tanggal harus kembali. */
    case DIPINJAM = 'dipinjam';

    /** Masih ada koleksi yang belum kembali dan hari ini sudah melewati tanggal harus kembali. */
    case TERLAMBAT = 'terlambat';

    /** Semua koleksi sudah memiliki tanggal kembali. */
    case SELESAI = 'selesai';

    /**
     * Mengembalikan nama status untuk ditampilkan.
     *
     * @return string Dipinjam, Terlambat, atau Selesai.
     */
    public function label(): string
    {
        return ucfirst($this->value); // contoh: "terlambat" menjadi "Terlambat"
    }
}
