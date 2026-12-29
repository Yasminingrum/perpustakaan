<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form pencatatan peminjaman (FR-06, FR-09).
 */
class SimpanPeminjamanRequest extends FormRequest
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
     * Membuang baris koleksi yang dibiarkan kosong sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $koleksi = $this->input('koleksi_ids', []); // daftar pilihan koleksi dari form

        if (is_array($koleksi)) { // hanya jika berupa array
            $this->merge([
                'koleksi_ids' => array_values(array_filter($koleksi, fn ($id): bool => $id !== null && $id !== '')), // buang yang kosong
            ]);
        }
    }

    /**
     * Aturan validasi peminjaman.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'anggota_id' => ['required', 'integer', 'exists:anggota,id'], // satu anggota wajib dipilih
            'koleksi_ids' => ['required', 'array', 'min:1'], // minimal satu koleksi
            'koleksi_ids.*' => ['integer', 'distinct', 'exists:koleksi,id'], // koleksi yang sama hanya sekali
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], // tidak boleh setelah hari ini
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
            'anggota_id.required' => 'Anggota wajib dipilih.',
            'anggota_id.integer' => 'Anggota wajib dipilih.',
            'anggota_id.exists' => 'Anggota tidak ditemukan.',
            'koleksi_ids.required' => 'Pilih minimal satu koleksi.',
            'koleksi_ids.array' => 'Pilih minimal satu koleksi.',
            'koleksi_ids.min' => 'Pilih minimal satu koleksi.',
            'koleksi_ids.*.integer' => 'Koleksi yang dipilih tidak valid.',
            'koleksi_ids.*.distinct' => 'Koleksi yang sama hanya boleh dipilih satu kali.',
            'koleksi_ids.*.exists' => 'Koleksi yang dipilih tidak ditemukan.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_pinjam.date_format' => 'Tanggal pinjam tidak valid.',
            'tanggal_pinjam.before_or_equal' => 'Tanggal pinjam tidak boleh setelah hari ini.',
        ];
    }
}
