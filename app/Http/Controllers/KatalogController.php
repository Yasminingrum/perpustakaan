<?php

namespace App\Http\Controllers;

use App\Services\KoleksiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan katalog koleksi untuk anggota dan petugas (FR-04, FR-05, SD-3).
 */
class KatalogController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  KoleksiService  $koleksiService  Aturan bisnis koleksi.
     */
    public function __construct(private KoleksiService $koleksiService) {}

    /**
     * Menampilkan katalog, dengan atau tanpa kata kunci pencarian.
     *
     * @param  Request  $request  Permintaan berisi parameter cari dan page.
     * @return View Halaman katalog.
     */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', '')); // kata kunci, kosong berarti semua koleksi

        return view('katalog.index', [
            'koleksi' => $this->koleksiService->daftar($cari), // 10 koleksi per halaman, urut judul
            'cari' => $cari, // ditampilkan kembali di kotak pencarian
        ]);
    }
}
