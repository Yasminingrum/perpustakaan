<?php

namespace App\Repositories\Interfaces;

use App\Models\JenisKoleksi;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data jenis koleksi.
 */
interface JenisKoleksiRepositoryInterface
{
    /**
     * Mengambil seluruh jenis, diurutkan menurut nama, beserta jumlah koleksinya.
     *
     * @return Collection<int, JenisKoleksi> Seluruh jenis koleksi.
     */
    public function daftar(): Collection;

    /**
     * Mencari jenis menurut nama, tanpa membedakan huruf besar dan kecil.
     *
     * @param  string  $nama  Nama jenis, misalnya "buku".
     * @return JenisKoleksi|null Jenis yang ditemukan, atau null.
     */
    public function cariNama(string $nama): ?JenisKoleksi;

    /**
     * Menambah jenis baru atau mengubah nama jenis yang ada.
     *
     * @param  array{nama: string}  $data  Data jenis.
     * @param  JenisKoleksi|null  $jenis  Jenis yang diubah; null untuk jenis baru.
     * @return JenisKoleksi Jenis yang tersimpan.
     */
    public function simpan(array $data, ?JenisKoleksi $jenis = null): JenisKoleksi;

    /**
     * Menghapus jenis koleksi.
     *
     * @param  JenisKoleksi  $jenis  Jenis yang dihapus.
     */
    public function hapus(JenisKoleksi $jenis): void;

    /**
     * Memeriksa apakah jenis masih dipakai koleksi.
     *
     * @param  JenisKoleksi  $jenis  Jenis yang diperiksa.
     * @return bool True jika ada koleksi berjenis ini.
     */
    public function masihDipakai(JenisKoleksi $jenis): bool;
}
