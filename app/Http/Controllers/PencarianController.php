<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Koleksi;
use App\Services\AnggotaService;
use App\Services\KoleksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pencarian cepat anggota dan koleksi untuk form peminjaman, dalam bentuk JSON.
 *
 * Form tidak lagi memuat seluruh anggota dan koleksi sekaligus, tetapi mencari sambil mengetik,
 * sehingga tetap ringan walaupun datanya ratusan atau ribuan.
 */
class PencarianController extends Controller
{
    /** Jumlah hasil pencarian paling banyak. */
    public const BATAS = 10;

    /**
     * Menerima service melalui dependency injection.
     *
     * @param  AnggotaService  $anggotaService  Pencarian anggota.
     * @param  KoleksiService  $koleksiService  Pencarian koleksi.
     */
    public function __construct(
        private AnggotaService $anggotaService,
        private KoleksiService $koleksiService,
    ) {}

    /**
     * Mencari anggota menurut nomor atau nama.
     *
     * @param  Request  $request  Permintaan berisi parameter q.
     * @return JsonResponse Daftar anggota beserta jumlah peminjaman berjalan dan terlambat.
     */
    public function anggota(Request $request): JsonResponse
    {
        $hasil = $this->anggotaService->cari((string) $request->query('q', ''), self::BATAS);

        return response()->json($hasil->map(fn (Anggota $anggota): array => self::dataAnggota($anggota))->values());
    }

    /**
     * Mencari koleksi menurut kode, judul, atau pengarang.
     *
     * @param  Request  $request  Permintaan berisi parameter q.
     * @return JsonResponse Daftar koleksi beserta jumlah tersedia.
     */
    public function koleksi(Request $request): JsonResponse
    {
        $hasil = $this->koleksiService->cari((string) $request->query('q', ''), self::BATAS);

        return response()->json($hasil->map(fn (Koleksi $koleksi): array => self::dataKoleksi($koleksi))->values());
    }

    /**
     * Data anggota yang dikirim ke form; juga dipakai saat form dikembalikan karena galat.
     *
     * @param  Anggota  $anggota  Anggota dengan hitungan peminjaman.
     * @return array{id: int, label: string, berjalan: int, terlambat: int}
     */
    public static function dataAnggota(Anggota $anggota): array
    {
        return [
            'id' => $anggota->id,
            'label' => $anggota->label(), // "A001 – Nama"
            'berjalan' => (int) $anggota->peminjaman_berjalan_count, // peminjaman yang belum selesai
            'terlambat' => (int) $anggota->peminjaman_terlambat_count, // peminjaman yang terlambat
        ];
    }

    /**
     * Data koleksi yang dikirim ke form; juga dipakai saat form dikembalikan karena galat.
     *
     * @param  Koleksi  $koleksi  Koleksi dengan jumlah dipinjam.
     * @return array{id: int, kode: string, judul: string, pengarang: string, tersedia: int, stok: int}
     */
    public static function dataKoleksi(Koleksi $koleksi): array
    {
        return [
            'id' => $koleksi->id,
            'kode' => $koleksi->kode,
            'judul' => $koleksi->judul,
            'pengarang' => $koleksi->pengarang,
            'tersedia' => $koleksi->tersedia(), // stok dikurangi yang belum kembali
            'stok' => $koleksi->stok,
        ];
    }
}
