<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembatalan peminjaman: alasan wajib diisi karena dicatat di riwayat.
 */
class BatalkanPeminjamanRequest extends FormRequest
{
    /**
     * Galat form pembatalan dipisah dari form pengembalian di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'batal';

    /**
     * Hak akses sudah diperiksa oleh PeranMiddleware.
     *
     * @return bool Selalu true.
     */
    public function authorize(): bool
    {
        return true; // route ini hanya untuk petugas
    }

    /**
     * Aturan validasi alasan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'max:255'],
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
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.string' => 'Alasan pembatalan harus berupa teks.',
            'alasan.max' => 'Alasan pembatalan paling banyak 255 karakter.',
        ];
    }
}
