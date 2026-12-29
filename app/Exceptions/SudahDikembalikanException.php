<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat petugas mencatat pengembalian koleksi yang sudah dikembalikan sebelumnya (FR-14).
 */
class SudahDikembalikanException extends RuntimeException
{
    /**
     * Membuat eksepsi dengan pesan bawaan berbahasa Indonesia.
     *
     * @param  string  $message  Pesan untuk pengguna.
     */
    public function __construct(string $message = 'Sebagian koleksi yang dipilih sudah dikembalikan sebelumnya. Muat ulang halaman, lalu coba lagi.')
    {
        parent::__construct($message); // teruskan pesan ke RuntimeException
    }
}
