<?php

namespace App\Http\Controllers;

use App\Services\JenisKoleksiService;
use App\Services\KoleksiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan katalog koleksi untuk anggota dan petugas (FR-04, FR-05, FR-06, SD-3).
 */
class KatalogController extends Controller
{
    /** Pilihan filter ketersediaan. */
    public const KETERSEDIAAN = ['tersedia' => 'Tersedia', 'habis' => 'Habis'];

    /**
     * Menerima service melalui dependency injection.
     *
     * @param  KoleksiService  $koleksiService  Aturan bisnis koleksi.
     * @param  JenisKoleksiService  $jenisKoleksiService  Pilihan jenis untuk filter.
     */
    public function __construct(
        private KoleksiService $koleksiService,
        private JenisKoleksiService $jenisKoleksiService,
    ) {}

    /**
     * Menampilkan katalog dengan kata kunci dan filter yang dapat digabung.
     *
     * Nilai filter yang tidak dikenal diabaikan sehingga katalog tetap tampil.
     *
     * @param  Request  $request  Permintaan berisi parameter cari, jenis, tahun, ketersediaan, dan page.
     * @return View Halaman katalog.
     */
    public function index(Request $request): View
    {
        $filter = [
            'cari' => trim((string) $request->query('cari', '')), // kata kunci, kosong berarti semua
            'jenis' => $this->angkaAtauNull($request->query('jenis')), // id jenis
            'tahun' => $this->angkaAtauNull($request->query('tahun')), // tahun terbit
            'ketersediaan' => array_key_exists((string) $request->query('ketersediaan'), self::KETERSEDIAAN)
                ? (string) $request->query('ketersediaan') // "tersedia" atau "habis"
                : null, // nilai lain diabaikan
        ];

        return view('katalog.index', [
            'koleksi' => $this->koleksiService->daftar($filter), // 10 koleksi per halaman, urut judul
            'filter' => $filter, // ditampilkan kembali di form
            'adaFilter' => $filter['cari'] !== '' || $filter['jenis'] !== null
                || $filter['tahun'] !== null || $filter['ketersediaan'] !== null, // untuk tombol hapus filter dan pesan kosong
            'pilihanJenis' => $this->jenisKoleksiService->daftar(), // pilihan filter jenis
            'pilihanTahun' => $this->koleksiService->daftarTahun(), // pilihan filter tahun
            'pilihanKetersediaan' => self::KETERSEDIAAN,
        ]);
    }

    /**
     * Mengubah parameter query menjadi bilangan bulat positif, atau null jika kosong atau tidak sah.
     *
     * @param  mixed  $nilai  Nilai dari query string.
     * @return int|null Bilangan bulat positif, atau null.
     */
    private function angkaAtauNull(mixed $nilai): ?int
    {
        if (! is_string($nilai) || ! ctype_digit($nilai)) { // hanya angka
            return null;
        }

        $angka = (int) $nilai;

        return $angka > 0 ? $angka : null; // 0 dianggap tidak memilih
    }
}
