<?php

namespace App\Repositories\Eloquent;

use App\Models\JenisKoleksi;
use App\Models\Koleksi;
use App\Repositories\Interfaces\JenisKoleksiRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Implementasi akses data jenis koleksi dengan Eloquent dan MySQL.
 */
class EloquentJenisKoleksiRepository implements JenisKoleksiRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function daftar(): Collection
    {
        return JenisKoleksi::query()
            ->withCount('koleksi') // jumlah koleksi per jenis, untuk tabel dan tombol Hapus
            ->orderBy('nama') // urut menurut nama
            ->get()
            ->toBase(); // ubah ke Collection biasa
    }

    /**
     * {@inheritDoc}
     */
    public function cariNama(string $nama): ?JenisKoleksi
    {
        return JenisKoleksi::query()->where('nama', trim($nama))->first(); // collation _ci: "buku" sama dengan "Buku"
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, ?JenisKoleksi $jenis = null): JenisKoleksi
    {
        $jenis ??= new JenisKoleksi; // jenis baru jika tidak diberikan
        $jenis->fill($data); // isi nama
        $jenis->save(); // INSERT atau UPDATE

        return $jenis;
    }

    /**
     * {@inheritDoc}
     */
    public function hapus(JenisKoleksi $jenis): void
    {
        $jenis->delete(); // DELETE; FK RESTRICT tetap menolak jika ternyata masih dipakai
    }

    /**
     * {@inheritDoc}
     */
    public function masihDipakai(JenisKoleksi $jenis): bool
    {
        return Koleksi::query()->where('jenis_koleksi_id', $jenis->id)->exists(); // SELECT EXISTS
    }
}
