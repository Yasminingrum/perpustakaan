<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat data yang akan dihapus (koleksi atau anggota) sudah tercatat di peminjaman (FR-18, FR-22).
 */
class DataMasihDipakaiException extends RuntimeException
{
    /**
     * Membuat eksepsi dengan alasan penolakan.
     *
     * @param  string  $message  Alasan penolakan untuk pengguna.
     */
    public function __construct(string $message)
    {
        parent::__construct($message); // teruskan alasan ke RuntimeException
    }
}
