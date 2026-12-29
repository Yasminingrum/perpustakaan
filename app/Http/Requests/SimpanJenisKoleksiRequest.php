<?php

namespace App\Http\Requests;

use App\Models\JenisKoleksi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form tambah dan ubah jenis koleksi (FR-21, FR-22).
 */
class SimpanJenisKoleksiRequest extends FormRequest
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
     * Menyiapkan data: membuang spasi di tepi nama sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['nama' => trim((string) $this->input('nama'))]); // " Buku " dianggap "Buku"
    }

    /**
     * Aturan validasi: nama wajib dan belum dipakai jenis lain.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $jenis = $this->route('jenisKoleksi'); // jenis yang diubah, null saat menambah

        if ($jenis instanceof JenisKoleksi) { // galat form ubah dipisah dari form tambah
            $this->errorBag = 'ubahJenis';
        }

        return [
            'nama' => [
                'required', 'string', 'max:50', // nama wajib, paling banyak 50 karakter
                Rule::unique('jenis_koleksi', 'nama') // nama tidak boleh sama (tanpa membedakan huruf besar)
                    ->ignore($jenis instanceof JenisKoleksi ? $jenis->id : null), // kecuali milik jenis ini sendiri
            ],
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
            'nama.required' => 'Nama jenis wajib diisi.',
            'nama.string' => 'Nama jenis harus berupa teks.',
            'nama.max' => 'Nama jenis paling banyak 50 karakter.',
            'nama.unique' => 'Jenis koleksi sudah ada.',
        ];
    }
}
