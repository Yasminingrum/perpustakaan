<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi form ubah peminjaman: aturan yang sama seperti mencatat, ditambah alasan perubahan.
 */
class UbahPeminjamanRequest extends SimpanPeminjamanRequest
{
    /**
     * Aturan validasi peminjaman ditambah alasan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(), // anggota, koleksi, dan tanggal pinjam
            'alasan' => ['required', 'string', 'max:255'], // dicatat di riwayat
        ];
    }

    /**
     * Pesan kesalahan berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'alasan.required' => 'Alasan perubahan wajib diisi.',
            'alasan.string' => 'Alasan perubahan harus berupa teks.',
            'alasan.max' => 'Alasan perubahan paling banyak 255 karakter.',
        ];
    }
}
