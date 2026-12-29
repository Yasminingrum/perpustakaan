<?php

namespace App\Http\Requests;

use App\Models\Koleksi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form tambah dan ubah koleksi (FR-16, FR-17, FR-19).
 *
 * Aturan dasar juga dipakai oleh impor CSV dan perintah terminal agar aturannya sama.
 */
class SimpanKoleksiRequest extends FormRequest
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
     * Aturan validasi form, termasuk kode yang belum dipakai.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $koleksi = $this->route('koleksi'); // koleksi yang diubah, null saat menambah
        $aturan = self::aturanDasar(); // aturan bersama

        $aturan['kode'][] = Rule::unique('koleksi', 'kode') // kode tidak boleh sama (FR-17)
            ->ignore($koleksi instanceof Koleksi ? $koleksi->id : null); // kecuali milik koleksi ini sendiri

        return $aturan;
    }

    /**
     * Pesan kesalahan berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::pesan(); // pesan bersama
    }

    /**
     * Aturan dasar data koleksi, tanpa pemeriksaan kode ganda.
     *
     * @return array<string, list<mixed>>
     */
    public static function aturanDasar(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20'], // kode wajib, paling banyak 20 karakter
            'judul' => ['required', 'string', 'max:200'], // judul wajib, paling banyak 200 karakter
            'pengarang' => ['required', 'string', 'max:150'], // pengarang wajib
            'penerbit' => ['nullable', 'string', 'max:150'], // penerbit boleh kosong
            'tahun' => ['nullable', 'integer', 'min:1000', 'max:'.now()->year], // tidak melebihi tahun berjalan
            'jenis_koleksi_id' => ['required', 'integer', Rule::exists('jenis_koleksi', 'id')], // jenis harus terdaftar (FR-21)
            'stok' => ['required', 'integer', 'min:0', 'max:65535'], // SMALLINT UNSIGNED
        ];
    }

    /**
     * Pesan kesalahan bersama untuk form, CSV, dan terminal.
     *
     * @return array<string, string>
     */
    public static function pesan(): array
    {
        return [
            'kode.required' => 'Kode koleksi wajib diisi.',
            'kode.max' => 'Kode koleksi paling banyak 20 karakter.',
            'kode.unique' => 'Kode koleksi sudah digunakan.',
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul paling banyak 200 karakter.',
            'pengarang.required' => 'Pengarang wajib diisi.',
            'pengarang.max' => 'Pengarang paling banyak 150 karakter.',
            'penerbit.max' => 'Penerbit paling banyak 150 karakter.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun paling kecil 1000.',
            'tahun.max' => 'Tahun tidak boleh melebihi tahun berjalan.',
            'jenis_koleksi_id.required' => 'Jenis koleksi wajib dipilih.',
            'jenis_koleksi_id.integer' => 'Jenis koleksi tidak terdaftar.',
            'jenis_koleksi_id.exists' => 'Jenis koleksi tidak terdaftar.',
            'stok.required' => 'Stok wajib diisi.',
            'stok.integer' => 'Stok harus berupa bilangan bulat.',
            'stok.min' => 'Stok tidak boleh kurang dari 0.',
            'stok.max' => 'Stok paling banyak 65535.',
            '*.string' => 'Isian harus berupa teks.',
        ];
    }
}
