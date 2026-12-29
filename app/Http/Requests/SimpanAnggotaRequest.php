<?php

namespace App\Http\Requests;

use App\Models\Anggota;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form tambah dan ubah anggota beserta akunnya (FR-20, FR-21).
 */
class SimpanAnggotaRequest extends FormRequest
{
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
     * Aturan validasi anggota. Password wajib saat menambah, boleh kosong saat mengubah.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $anggota = $this->route('anggota'); // anggota yang diubah, null saat menambah
        $anggotaId = $anggota instanceof Anggota ? $anggota->id : null; // id anggota yang diabaikan
        $userId = $anggota instanceof Anggota ? $anggota->user_id : null; // id akun yang diabaikan

        return [
            'nomor_anggota' => ['required', 'string', 'max:20', Rule::unique('anggota', 'nomor_anggota')->ignore($anggotaId)],
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'], // hanya angka, +, -, spasi
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$anggota === null ? 'required' : 'nullable', 'string', 'min:8'], // wajib hanya saat menambah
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
            'nomor_anggota.required' => 'Nomor anggota wajib diisi.',
            'nomor_anggota.max' => 'Nomor anggota paling banyak 20 karakter.',
            'nomor_anggota.unique' => 'Nomor anggota sudah digunakan.',
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama paling banyak 100 karakter.',
            'alamat.max' => 'Alamat paling banyak 255 karakter.',
            'telepon.max' => 'Telepon paling banyak 20 karakter.',
            'telepon.regex' => 'Telepon hanya boleh berisi angka, tanda +, tanda -, dan spasi.',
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
