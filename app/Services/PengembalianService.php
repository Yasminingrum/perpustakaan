<?php

namespace App\Services;

use App\Exceptions\SudahDikembalikanException;
use App\Models\Peminjaman;
use App\Repositories\Interfaces\PeminjamanRepositoryInterface;
use Carbon\CarbonImmutable;

/**
 * Aturan bisnis pencatatan pengembalian, terpisah dari PeminjamanService (High Cohesion).
 */
class PengembalianService
{
    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  PeminjamanRepositoryInterface  $repositori  Akses data peminjaman.
     */
    public function __construct(private PeminjamanRepositoryInterface $repositori) {}

    /**
     * Mencatat pengembalian satu, beberapa, atau semua koleksi sebuah peminjaman (FR-13).
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang koleksinya dikembalikan.
     * @param  list<int>  $koleksiIds  Id koleksi yang dikembalikan.
     * @param  string  $tanggalKembali  Tanggal kembali (Y-m-d).
     * @param  int  $petugasId  Id petugas penerima.
     * @return Peminjaman Peminjaman yang sudah diperbarui.
     *
     * @throws SudahDikembalikanException Jika ada koleksi yang sudah dikembalikan.
     */
    public function catat(Peminjaman $peminjaman, array $koleksiIds, string $tanggalKembali, int $petugasId): Peminjaman
    {
        $tanggal = CarbonImmutable::parse($tanggalKembali)->toDateString(); // seragamkan format Y-m-d

        return $this->repositori->kembalikan($peminjaman, $koleksiIds, $tanggal, $petugasId); // simpan dalam transaksi
    }
}
