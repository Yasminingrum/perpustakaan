<?php

namespace App\Enums;

/**
 * Jenis perubahan yang dicatat di riwayat peminjaman.
 */
enum AksiRiwayat: string
{
    /** Tanggal, anggota, atau koleksi peminjaman diubah. */
    case UBAH = 'ubah';

    /** Peminjaman dibatalkan (dihapus) karena salah catat. */
    case BATAL = 'batal';

    /**
     * Mengembalikan nama aksi untuk ditampilkan.
     *
     * @return string Diubah atau Dibatalkan.
     */
    public function label(): string
    {
        return match ($this) {
            self::UBAH => 'Diubah',
            self::BATAL => 'Dibatalkan',
        };
    }
}
