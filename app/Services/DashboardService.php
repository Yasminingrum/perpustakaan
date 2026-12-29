<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Repositories\Interfaces\AnggotaRepositoryInterface;
use App\Repositories\Interfaces\KoleksiRepositoryInterface;
use App\Repositories\Interfaces\PeminjamanRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Menyusun isi dashboard petugas (FR-30) dan dashboard anggota (FR-33, FR-34).
 */
class DashboardService
{
    /** Jumlah peminjaman terlambat yang ditampilkan di dashboard petugas. */
    public const BATAS_TERLAMBAT = 5;

    /** Jumlah koleksi rekomendasi untuk anggota. */
    public const BATAS_REKOMENDASI = 5;

    /** Jumlah koleksi terpopuler di laporan petugas. */
    public const BATAS_TERPOPULER = 10;

    /** Pilihan periode laporan. */
    public const PERIODE = ['bulan' => 'Bulan ini', 'tahun' => 'Tahun ini', 'semua' => 'Semua waktu'];

    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  PeminjamanRepositoryInterface  $peminjaman  Akses data peminjaman.
     * @param  KoleksiRepositoryInterface  $koleksi  Akses data koleksi.
     * @param  AnggotaRepositoryInterface  $anggota  Akses data anggota.
     */
    public function __construct(
        private PeminjamanRepositoryInterface $peminjaman,
        private KoleksiRepositoryInterface $koleksi,
        private AnggotaRepositoryInterface $anggota,
    ) {}

    /**
     * Laporan untuk petugas (FR-30).
     *
     * Keadaan saat ini (anggota, koleksi, eksemplar dipinjam, terlambat) tidak bergantung periode;
     * jumlah peminjaman dan koleksi terpopuler dihitung dalam periode yang dipilih.
     *
     * @param  string  $periode  bulan, tahun, atau semua; nilai lain dianggap semua.
     * @return array{periode: string, sejak: string|null, jumlah_anggota: int, jumlah_koleksi: int, total_eksemplar: int, eksemplar_dipinjam: int, peminjaman_terlambat: int, peminjaman_periode: int, eksemplar_periode: int, terpopuler: Collection<int, Koleksi>, daftar_terlambat: Collection<int, Peminjaman>} Isi laporan.
     */
    public function ringkasanPetugas(string $periode = 'semua'): array
    {
        $periode = array_key_exists($periode, self::PERIODE) ? $periode : 'semua'; // nilai tidak dikenal: semua waktu
        $sejak = $this->awalPeriode($periode); // tanggal awal, atau null
        $angka = $this->peminjaman->ringkasan(); // eksemplar dipinjam dan peminjaman terlambat saat ini
        $dalamPeriode = $this->peminjaman->jumlahSejak($sejak); // transaksi dan eksemplar dalam periode

        return [
            'periode' => $periode,
            'sejak' => $sejak,
            'jumlah_anggota' => $this->anggota->jumlah(),
            'jumlah_koleksi' => $this->koleksi->jumlah(), // jumlah judul
            'total_eksemplar' => $this->koleksi->totalEksemplar(), // jumlah stok
            'eksemplar_dipinjam' => $angka['eksemplar_dipinjam'],
            'peminjaman_terlambat' => $angka['peminjaman_terlambat'],
            'peminjaman_periode' => $dalamPeriode['transaksi'],
            'eksemplar_periode' => $dalamPeriode['eksemplar'],
            'terpopuler' => $this->koleksi->palingSeringDipinjam(self::BATAS_TERPOPULER, $sejak),
            'daftar_terlambat' => $this->peminjaman->terlambat(self::BATAS_TERLAMBAT), // paling lama terlambat di atas
        ];
    }

    /**
     * Tanggal awal periode laporan.
     *
     * @param  string  $periode  bulan, tahun, atau semua.
     * @return string|null Tanggal awal (Y-m-d), atau null untuk semua waktu.
     */
    private function awalPeriode(string $periode): ?string
    {
        return match ($periode) {
            'bulan' => today()->startOfMonth()->toDateString(), // tanggal 1 bulan ini
            'tahun' => today()->startOfYear()->toDateString(), // 1 Januari tahun ini
            default => null,
        };
    }

    /**
     * Koleksi yang sedang dipinjam anggota (belum kembali), dari tanggal harus kembali terdekat (FR-33).
     *
     * @param  Anggota  $anggota  Anggota yang sedang login.
     * @return Collection<int, DetailPeminjaman> Detail yang belum kembali, dengan relasi peminjaman dan koleksi.
     */
    public function pinjamanBerjalan(Anggota $anggota): Collection
    {
        return $this->peminjaman->milikAnggota($anggota)
            ->flatMap(function (Peminjaman $peminjaman): Collection {
                return $peminjaman->detail
                    ->whereNull('tanggal_kembali') // hanya yang belum kembali
                    ->each(fn (DetailPeminjaman $detail) => $detail->setRelation('peminjaman', $peminjaman)) // tanpa query tambahan
                    ->toBase();
            })
            ->sortBy(fn (DetailPeminjaman $detail): string => $detail->peminjaman->tanggal_harus_kembali->toDateString()) // terdekat di atas
            ->values();
    }

    /**
     * Rekomendasi koleksi untuk anggota (FR-34).
     *
     * Utamanya koleksi yang paling sering dipinjam; jika belum ada riwayat peminjaman, koleksi terbaru.
     * Hanya koleksi yang tersedia dan belum pernah dipinjam anggota itu.
     *
     * @param  Anggota  $anggota  Anggota yang diberi rekomendasi.
     * @param  int  $batas  Jumlah paling banyak.
     * @return Collection<int, Koleksi> Koleksi rekomendasi.
     */
    public function rekomendasi(Anggota $anggota, int $batas = self::BATAS_REKOMENDASI): Collection
    {
        $populer = $this->koleksi->terpopuler($anggota, $batas); // dari riwayat peminjaman semua anggota

        if ($populer->isNotEmpty()) { // ada koleksi populer yang bisa direkomendasikan
            return $populer;
        }

        return $this->koleksi->terbaru($anggota, $batas); // belum ada riwayat: koleksi terbaru
    }
}
