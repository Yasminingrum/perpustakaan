<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat salah satu koleksi yang akan dipinjam tidak memiliki stok tersedia.
 * Seluruh transaksi peminjaman dibatalkan (FR-12).
 */
class StokHabisException extends RuntimeException
{
    /**
     * Membuat eksepsi beserta daftar judul yang habis.
     *
     * @param  list<string>  $judulHabis  Judul koleksi yang stoknya habis.
     */
    public function __construct(public readonly array $judulHabis)
    {
        parent::__construct('Stok koleksi habis: '.implode(', ', $judulHabis).'.'); // pesan berisi semua judul
    }
}
