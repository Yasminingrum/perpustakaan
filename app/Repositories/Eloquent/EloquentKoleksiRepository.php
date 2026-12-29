<?php

namespace App\Repositories\Eloquent;

use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Repositories\Interfaces\KoleksiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Implementasi akses data koleksi dengan Eloquent dan MySQL.
 */
class EloquentKoleksiRepository implements KoleksiRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function daftar(?string $cari, int $perHalaman): LengthAwarePaginator
    {
        $cari = trim((string) $cari); // buang spasi di awal dan akhir kata kunci

        return Koleksi::query()
            ->denganJumlahDipinjam() // tambahkan dipinjam_count dengan withCount (tanpa N+1)
            ->when($cari !== '', function (Builder $query) use ($cari): void { // syarat hanya jika kata kunci diisi
                $pola = '%'.$this->lolosLike($cari).'%'; // cari kata di tengah teks
                $query->where(function (Builder $syarat) use ($pola): void {
                    $syarat->where('judul', 'like', $pola) // judul memuat kata
                        ->orWhere('pengarang', 'like', $pola); // atau pengarang memuat kata
                });
            })
            ->orderBy('judul') // urut menurut judul (memakai indeks judul)
            ->orderBy('kode') // urutan tetap jika judulnya sama
            ->paginate($perHalaman) // LIMIT 10 dan hitung jumlah total
            ->withQueryString(); // tautan halaman membawa kata kunci
    }

    /**
     * {@inheritDoc}
     */
    public function semua(): Collection
    {
        return Koleksi::query()
            ->denganJumlahDipinjam() // jumlah dipinjam untuk stok tersedia
            ->orderBy('judul') // urut menurut judul
            ->orderBy('kode')
            ->get()
            ->toBase(); // ubah ke Collection biasa
    }

    /**
     * {@inheritDoc}
     */
    public function cariKode(string $kode): ?Koleksi
    {
        return Koleksi::query()->where('kode', $kode)->first(); // memakai indeks unik kode
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, ?Koleksi $koleksi = null): Koleksi
    {
        $koleksi ??= new Koleksi; // koleksi baru jika tidak diberikan
        $koleksi->fill($data); // isi hanya kolom di $fillable
        $koleksi->save(); // INSERT atau UPDATE

        return $koleksi;
    }

    /**
     * {@inheritDoc}
     */
    public function hapus(Koleksi $koleksi): void
    {
        $koleksi->delete(); // DELETE koleksi
    }

    /**
     * {@inheritDoc}
     */
    public function pernahDipinjam(Koleksi $koleksi): bool
    {
        return DetailPeminjaman::query()->where('koleksi_id', $koleksi->id)->exists(); // SELECT EXISTS
    }

    /**
     * {@inheritDoc}
     */
    public function jumlahDipinjam(Koleksi $koleksi): int
    {
        return DetailPeminjaman::query()
            ->where('koleksi_id', $koleksi->id) // detail koleksi ini
            ->whereNull('tanggal_kembali') // yang belum kembali
            ->count();
    }

    /**
     * Meloloskan karakter khusus LIKE (% dan _) agar dicari sebagai teks biasa.
     *
     * @param  string  $teks  Kata kunci dari pengguna.
     * @return string Kata kunci yang aman dipakai di pola LIKE.
     */
    private function lolosLike(string $teks): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $teks); // tambahkan garis miring terbalik
    }
}
