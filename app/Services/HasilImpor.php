<?php

namespace App\Services;

/**
 * Ringkasan hasil impor CSV: jumlah baris yang berhasil serta daftar baris yang gagal (FR-25).
 */
final class HasilImpor
{
    /**
     * Membuat ringkasan hasil impor.
     *
     * @param  int  $berhasil  Jumlah baris yang tersimpan.
     * @param  list<array{baris: int, alasan: string}>  $gagal  Nomor baris dan alasan setiap baris yang gagal.
     */
    public function __construct(
        public readonly int $berhasil,
        public readonly array $gagal,
    ) {}

    /**
     * Mengubah ringkasan menjadi array agar dapat disimpan di session.
     *
     * @return array{berhasil: int, gagal: list<array{baris: int, alasan: string}>}
     */
    public function keArray(): array
    {
        return ['berhasil' => $this->berhasil, 'gagal' => $this->gagal]; // bentuk sederhana untuk flash session
    }
}
