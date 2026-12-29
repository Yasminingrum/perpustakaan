<?php

namespace App\Http\Requests;

use App\Models\Peminjaman;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form pengembalian (FR-13, FR-14).
 */
class SimpanPengembalianRequest extends FormRequest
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
     * Aturan validasi pengembalian.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Peminjaman $peminjaman */
        $peminjaman = $this->route('peminjaman'); // peminjaman dari alamat /peminjaman/{peminjaman}

        $koleksiMilikPeminjaman = $peminjaman->detail()->pluck('koleksi_id')->all(); // koleksi di peminjaman ini

        return [
            'koleksi_ids' => ['required', 'array', 'min:1'], // minimal satu koleksi dicentang
            'koleksi_ids.*' => ['integer', 'distinct', Rule::in($koleksiMilikPeminjaman)], // hanya koleksi peminjaman ini
            'tanggal_kembali' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$peminjaman->tanggal_pinjam->toDateString(), // tidak sebelum tanggal pinjam
                'before_or_equal:today', // tidak setelah hari ini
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
            'koleksi_ids.required' => 'Pilih minimal satu koleksi yang dikembalikan.',
            'koleksi_ids.array' => 'Pilih minimal satu koleksi yang dikembalikan.',
            'koleksi_ids.min' => 'Pilih minimal satu koleksi yang dikembalikan.',
            'koleksi_ids.*.integer' => 'Koleksi yang dipilih tidak valid.',
            'koleksi_ids.*.distinct' => 'Koleksi yang sama hanya boleh dipilih satu kali.',
            'koleksi_ids.*.in' => 'Koleksi yang dipilih bukan bagian dari peminjaman ini.',
            'tanggal_kembali.required' => 'Tanggal kembali wajib diisi.',
            'tanggal_kembali.date_format' => 'Tanggal kembali tidak valid.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'tanggal_kembali.before_or_equal' => 'Tanggal kembali tidak boleh setelah hari ini.',
        ];
    }
}
