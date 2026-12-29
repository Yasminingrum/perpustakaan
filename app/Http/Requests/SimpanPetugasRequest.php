<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form tambah dan ubah akun petugas (FR-27).
 */
class SimpanPetugasRequest extends FormRequest
{
    /**
     * Hak akses sudah diperiksa oleh PeranMiddleware.
     *
     * @return bool Selalu true.
     */
    public function authorize(): bool
    {
        return true; // route ini hanya untuk petugas utama
    }

    /**
     * Aturan validasi. Password wajib saat menambah, boleh kosong saat mengubah.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $petugas = $this->route('petugas'); // akun yang diubah, null saat menambah
        $mengubah = $petugas instanceof User; // true jika form ubah

        return [
            'nama' => ['required', 'string', 'max:100'], // nama wajib
            'email' => [
                'required', 'string', 'email', 'max:150', // format email
                Rule::unique('users', 'email')->ignore($mengubah ? $petugas->id : null), // email belum dipakai akun lain
            ],
            'password' => [$mengubah ? 'nullable' : 'required', 'string', 'min:8'], // kosong saat ubah: password tetap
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
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama paling banyak 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email paling banyak 150 karakter.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password paling sedikit 8 karakter.',
            '*.string' => 'Isian harus berupa teks.',
        ];
    }
}
