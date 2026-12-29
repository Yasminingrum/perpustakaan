<?php

namespace App\Services;

use App\Exceptions\DataMasihDipakaiException;
use App\Models\JenisKoleksi;
use App\Repositories\Interfaces\JenisKoleksiRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Aturan bisnis pengelolaan jenis koleksi (FR-21, FR-22, FR-23).
 */
class JenisKoleksiService
{
    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  JenisKoleksiRepositoryInterface  $repositori  Akses data jenis koleksi.
     */
    public function __construct(private JenisKoleksiRepositoryInterface $repositori) {}

    /**
     * Mengambil seluruh jenis koleksi menurut nama, beserta jumlah koleksinya.
     *
     * @return Collection<int, JenisKoleksi> Seluruh jenis koleksi.
     */
    public function daftar(): Collection
    {
        return $this->repositori->daftar(); // teruskan ke repository
    }

    /**
     * Mencari jenis koleksi menurut nama tanpa membedakan huruf besar dan kecil.
     *
     * @param  string  $nama  Nama jenis.
     * @return JenisKoleksi|null Jenis yang ditemukan, atau null.
     */
    public function cariNama(string $nama): ?JenisKoleksi
    {
        return $this->repositori->cariNama($nama); // teruskan ke repository
    }

    /**
     * Menambah atau mengubah jenis koleksi.
     *
     * @param  array{nama: string}  $data  Data yang sudah lolos validasi.
     * @param  JenisKoleksi|null  $jenis  Jenis yang diubah; null untuk jenis baru.
     * @return JenisKoleksi Jenis yang tersimpan.
     */
    public function simpan(array $data, ?JenisKoleksi $jenis = null): JenisKoleksi
    {
        return $this->repositori->simpan(['nama' => trim($data['nama'])], $jenis); // simpan nama tanpa spasi tepi
    }

    /**
     * Menghapus jenis koleksi yang belum dipakai koleksi mana pun (FR-23).
     *
     * @param  JenisKoleksi  $jenis  Jenis yang dihapus.
     *
     * @throws DataMasihDipakaiException Jika masih ada koleksi berjenis ini.
     */
    public function hapus(JenisKoleksi $jenis): void
    {
        if ($this->repositori->masihDipakai($jenis)) { // tanyakan ke repository
            throw new DataMasihDipakaiException('Jenis koleksi tidak dapat dihapus karena masih dipakai koleksi.');
        }

        $this->repositori->hapus($jenis); // DELETE jenis
    }
}
