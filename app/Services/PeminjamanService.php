<?php

namespace App\Services;

use App\Exceptions\PeminjamanTerkunciException;
use App\Exceptions\StokHabisException;
use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\RiwayatPeminjaman;
use App\Repositories\Interfaces\PeminjamanRepositoryInterface;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Aturan bisnis pencatatan peminjaman: menghitung tanggal harus kembali dan menyimpan peminjaman.
 */
class PeminjamanService
{
    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  PeminjamanRepositoryInterface  $repositori  Akses data peminjaman.
     */
    public function __construct(private PeminjamanRepositoryInterface $repositori) {}

    /**
     * Mengambil daftar peminjaman dari yang terbaru, dengan pencarian anggota dan filter status opsional.
     *
     * @param  array{cari?: string|null, status?: string|null}  $filter  Nomor atau nama anggota, dan status.
     * @param  int  $perHalaman  Jumlah baris per halaman.
     * @return LengthAwarePaginator<int, Peminjaman> Halaman daftar peminjaman.
     */
    public function daftar(array $filter = [], int $perHalaman = 10): LengthAwarePaginator
    {
        return $this->repositori->daftar($perHalaman, $filter); // teruskan ke repository
    }

    /**
     * Mengambil seluruh peminjaman milik seorang anggota, dari yang terbaru (FR-31).
     *
     * @param  Anggota  $anggota  Anggota yang sedang login.
     * @return Collection<int, Peminjaman> Peminjaman beserta detail dan koleksinya.
     */
    public function milikAnggota(Anggota $anggota): Collection
    {
        return $this->repositori->milikAnggota($anggota); // teruskan ke repository
    }

    /**
     * Mencatat peminjaman satu atau beberapa koleksi oleh satu anggota.
     *
     * @param  int  $anggotaId  Id anggota peminjam.
     * @param  list<int>  $koleksiIds  Id koleksi yang dipinjam.
     * @param  string  $tanggalPinjam  Tanggal pinjam (Y-m-d).
     * @param  int  $petugasId  Id petugas pencatat.
     * @return Peminjaman Peminjaman yang tersimpan.
     *
     * @throws StokHabisException Jika salah satu koleksi habis.
     */
    public function catat(int $anggotaId, array $koleksiIds, string $tanggalPinjam, int $petugasId): Peminjaman
    {
        $tanggal = CarbonImmutable::parse($tanggalPinjam)->startOfDay(); // ubah teks menjadi tanggal
        $harusKembali = $this->hitungTanggalHarusKembali($tanggal); // tanggal pinjam + 7 hari (FR-07)

        return $this->repositori->simpan([
            'anggota_id' => $anggotaId,
            'petugas_id' => $petugasId, // petugas pencatat (FR-08)
            'tanggal_pinjam' => $tanggal->toDateString(),
            'tanggal_harus_kembali' => $harusKembali->toDateString(),
        ], $koleksiIds); // stok diperiksa di dalam transaksi repository
    }

    /**
     * Mengubah anggota, koleksi, dan tanggal pinjam; tanggal harus kembali dihitung ulang.
     *
     * Perubahan dicatat di riwayat beserta alasannya. Hanya boleh selama belum ada koleksi yang kembali.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang diubah.
     * @param  int  $anggotaId  Id anggota peminjam.
     * @param  list<int>  $koleksiIds  Seluruh koleksi sesudah diubah.
     * @param  string  $tanggalPinjam  Tanggal pinjam (Y-m-d).
     * @param  int  $petugasId  Petugas yang mengubah.
     * @param  string  $alasan  Alasan perubahan.
     * @return bool True jika ada perubahan; false jika isinya sama seperti sebelumnya.
     *
     * @throws PeminjamanTerkunciException Jika sudah ada koleksi yang dikembalikan.
     * @throws StokHabisException Jika koleksi tambahan habis.
     */
    public function ubah(Peminjaman $peminjaman, int $anggotaId, array $koleksiIds, string $tanggalPinjam, int $petugasId, string $alasan): bool
    {
        $tanggal = CarbonImmutable::parse($tanggalPinjam)->startOfDay();

        return $this->repositori->ubah($peminjaman, [
            'anggota_id' => $anggotaId,
            'tanggal_pinjam' => $tanggal->toDateString(),
            'tanggal_harus_kembali' => $this->hitungTanggalHarusKembali($tanggal)->toDateString(), // tetap 7 hari
        ], $koleksiIds, $petugasId, trim($alasan));
    }

    /**
     * Membatalkan peminjaman yang salah catat. Isinya tetap tersimpan di riwayat.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang dibatalkan.
     * @param  int  $petugasId  Petugas yang membatalkan.
     * @param  string  $alasan  Alasan pembatalan.
     *
     * @throws PeminjamanTerkunciException Jika sudah ada koleksi yang dikembalikan.
     */
    public function batalkan(Peminjaman $peminjaman, int $petugasId, string $alasan): void
    {
        $this->repositori->batalkan($peminjaman, $petugasId, trim($alasan));
    }

    /**
     * Riwayat perubahan satu peminjaman, dari yang terbaru.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang dilihat.
     * @return Collection<int, RiwayatPeminjaman> Riwayat beserta petugasnya.
     */
    public function riwayat(Peminjaman $peminjaman): Collection
    {
        return $this->repositori->riwayat($peminjaman);
    }

    /**
     * Seluruh riwayat perubahan dan pembatalan, dari yang terbaru.
     *
     * @param  int  $perHalaman  Jumlah baris per halaman.
     * @return LengthAwarePaginator<int, RiwayatPeminjaman> Halaman riwayat.
     */
    public function semuaRiwayat(int $perHalaman = 20): LengthAwarePaginator
    {
        return $this->repositori->semuaRiwayat($perHalaman);
    }

    /**
     * Memuat data rincian peminjaman.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang akan ditampilkan.
     * @return Peminjaman Peminjaman dengan relasinya.
     */
    public function rincian(Peminjaman $peminjaman): Peminjaman
    {
        return $this->repositori->rincian($peminjaman); // teruskan ke repository
    }

    /**
     * Menghitung tanggal harus kembali.
     *
     * Padanan overloading di PHP: menerima objek tanggal atau teks (union type),
     * dan parameter lama pinjam boleh tidak diisi (BAB 6.4).
     *
     * @param  CarbonInterface|string  $tanggalPinjam  Tanggal mulai meminjam.
     * @param  int  $lama  Lama pinjam dalam hari, bawaan 7 hari.
     * @return CarbonImmutable Tanggal harus kembali.
     *
     * @throws InvalidFormatException Jika teks tanggal tidak dapat dibaca.
     */
    public function hitungTanggalHarusKembali(CarbonInterface|string $tanggalPinjam, int $lama = Peminjaman::LAMA_PINJAM): CarbonImmutable
    {
        $tanggal = is_string($tanggalPinjam) // periksa jenis masukan
            ? CarbonImmutable::parse($tanggalPinjam) // teks: baca dengan Carbon, galat jika tidak valid
            : CarbonImmutable::instance($tanggalPinjam); // objek: salin menjadi CarbonImmutable

        return $tanggal->startOfDay()->addDays($lama); // Carbon menangani akhir bulan, akhir tahun, dan kabisat
    }
}
