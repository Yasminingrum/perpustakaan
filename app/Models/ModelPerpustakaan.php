<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class induk abstrak untuk model perpustakaan (Anggota, Koleksi, Peminjaman).
 *
 * Mewajibkan method label() sehingga komponen pilihan di form cukup memanggil label()
 * tanpa memeriksa jenis objeknya (polymorphism, BAB 6.4).
 */
abstract class ModelPerpustakaan extends Model
{
    /**
     * Menghasilkan teks singkat yang mewakili objek, misalnya "K001 – Dasar Pemrograman".
     *
     * @return string Teks label objek.
     */
    abstract public function label(): string;
}
