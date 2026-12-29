<?php

namespace App\Repositories\Interfaces;

use App\Models\Anggota;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Kontrak akses data anggota beserta akunnya.
 */
interface AnggotaRepositoryInterface
{
    /**
     * Mengambil anggota per halaman, diurutkan menurut nomor anggota.
     *
     * @param  int  $perHalaman  Jumlah anggota per halaman.
     * @return LengthAwarePaginator<int, Anggota> Halaman anggota.
     */
    public function daftar(int $perHalaman): LengthAwarePaginator;

    /**
     * Mengambil seluruh anggota, misalnya untuk pilihan di form peminjaman.
     *
     * @return Collection<int, Anggota> Seluruh anggota.
     */
    public function semua(): Collection;

    /**
     * Menyimpan anggota dan akunnya dalam satu transaksi.
     *
     * @param  array{nomor_anggota: string, nama: string, alamat?: string|null, telepon?: string|null, email: string, password?: string|null}  $data  Data anggota dan akun.
     * @param  Anggota|null  $anggota  Anggota yang diubah; null untuk anggota baru.
     * @return Anggota Anggota yang tersimpan.
     */
    public function simpan(array $data, ?Anggota $anggota = null): Anggota;

    /**
     * Menghapus anggota beserta akunnya dalam satu transaksi.
     *
     * @param  Anggota  $anggota  Anggota yang dihapus.
     */
    public function hapus(Anggota $anggota): void;

    /**
     * Memeriksa apakah anggota memiliki catatan peminjaman.
     *
     * @param  Anggota  $anggota  Anggota yang diperiksa.
     * @return bool True jika pernah meminjam.
     */
    public function pernahMeminjam(Anggota $anggota): bool;
}
