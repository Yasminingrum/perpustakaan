<?php

namespace App\Enums;

/**
 * Jenis koleksi perpustakaan. Disimpan di kolom koleksi.jenis.
 */
enum JenisKoleksi: string
{
    case BUKU = 'buku';
    case MAJALAH = 'majalah';
    case JURNAL = 'jurnal';
    case REFERENSI = 'referensi';

    /**
     * Mengembalikan nama jenis untuk ditampilkan.
     *
     * @return string Nama jenis dengan huruf awal kapital.
     */
    public function label(): string
    {
        return ucfirst($this->value); // contoh: "buku" menjadi "Buku"
    }

    /**
     * Mengembalikan seluruh nilai jenis, misalnya untuk aturan validasi.
     *
     * @return list<string> Daftar nilai: buku, majalah, jurnal, referensi.
     */
    public static function nilai(): array
    {
        return array_map(fn (self $jenis): string => $jenis->value, self::cases()); // ambil value setiap case
    }
}
