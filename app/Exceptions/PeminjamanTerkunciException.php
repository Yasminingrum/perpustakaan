<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat peminjaman yang sudah memiliki pengembalian akan diubah atau dibatalkan.
 *
 * Setelah ada koleksi yang kembali, peminjaman menjadi bagian riwayat dan tidak boleh diubah lagi.
 */
class PeminjamanTerkunciException extends RuntimeException
{
    /**
     * Membuat eksepsi dengan pesan untuk pengguna.
     *
     * @param  string  $message  Alasan penolakan.
     */
    public function __construct(string $message = 'Peminjaman tidak dapat diubah karena sudah ada koleksi yang dikembalikan.')
    {
        parent::__construct($message);
    }
}
