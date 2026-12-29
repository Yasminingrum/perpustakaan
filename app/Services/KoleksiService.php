<?php

namespace App\Services;

use App\Exceptions\DataMasihDipakaiException;
use App\Models\Koleksi;
use App\Repositories\Interfaces\KoleksiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis pengelolaan koleksi dan katalog.
 */
class KoleksiService
{
    /** Jumlah koleksi per halaman katalog (FR-04). */
    public const PER_HALAMAN = 10;

    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  KoleksiRepositoryInterface  $repositori  Akses data koleksi.
     */
    public function __construct(private KoleksiRepositoryInterface $repositori) {}

    /**
     * Mengambil koleksi per halaman, diurutkan menurut judul, dengan pencarian opsional.
     *
     * @param  string|null  $cari  Kata kunci judul atau pengarang.
     * @param  int  $perHalaman  Jumlah koleksi per halaman.
     * @return LengthAwarePaginator<int, Koleksi> Halaman koleksi.
     */
    public function daftar(?string $cari = null, int $perHalaman = self::PER_HALAMAN): LengthAwarePaginator
    {
        return $this->repositori->daftar($cari, $perHalaman); // teruskan ke repository
    }

    /**
     * Mengambil seluruh koleksi beserta stok tersedianya.
     *
     * @return Collection<int, Koleksi> Seluruh koleksi.
     */
    public function semua(): Collection
    {
        return $this->repositori->semua(); // teruskan ke repository
    }

    /**
     * Mencari koleksi berdasarkan kode.
     *
     * @param  string  $kode  Kode koleksi.
     * @return Koleksi|null Koleksi yang ditemukan, atau null.
     */
    public function cariKode(string $kode): ?Koleksi
    {
        return $this->repositori->cariKode($kode); // teruskan ke repository
    }

    /**
     * Menambah atau mengubah koleksi. Stok tidak boleh lebih kecil dari jumlah yang sedang dipinjam (FR-19).
     *
     * @param  array<string, mixed>  $data  Data koleksi yang sudah lolos validasi.
     * @param  Koleksi|null  $koleksi  Koleksi yang diubah; null untuk koleksi baru.
     * @return Koleksi Koleksi yang tersimpan.
     *
     * @throws ValidationException Jika stok lebih kecil dari jumlah yang sedang dipinjam.
     */
    public function simpan(array $data, ?Koleksi $koleksi = null): Koleksi
    {
        if ($koleksi !== null && isset($data['stok'])) { // hanya saat mengubah koleksi yang sudah ada
            $dipinjam = $this->repositori->jumlahDipinjam($koleksi); // eksemplar yang belum kembali

            if ((int) $data['stok'] < $dipinjam) { // stok baru lebih kecil dari yang sedang dipinjam
                throw ValidationException::withMessages([
                    'stok' => "Stok tidak boleh lebih kecil dari jumlah yang sedang dipinjam ({$dipinjam}).",
                ]);
            }
        }

        return $this->repositori->simpan($data, $koleksi); // INSERT atau UPDATE
    }

    /**
     * Menghapus koleksi yang belum pernah dipinjam (FR-18).
     *
     * @param  Koleksi  $koleksi  Koleksi yang dihapus.
     *
     * @throws DataMasihDipakaiException Jika koleksi sudah tercatat di peminjaman.
     */
    public function hapus(Koleksi $koleksi): void
    {
        if ($this->repositori->pernahDipinjam($koleksi)) { // tanyakan ke repository
            throw new DataMasihDipakaiException('Koleksi tidak dapat dihapus karena tercatat di peminjaman.');
        }

        $this->repositori->hapus($koleksi); // DELETE koleksi
    }
}
