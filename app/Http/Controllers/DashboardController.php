<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan dashboard sesuai peran: petugas (FR-30) atau anggota (FR-33, FR-34).
 */
class DashboardController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  DashboardService  $dashboardService  Penyusun isi dashboard.
     */
    public function __construct(private DashboardService $dashboardService) {}

    /**
     * Menampilkan dashboard petugas atau dashboard anggota.
     *
     * @param  Request  $request  Permintaan dari pengguna yang sudah login.
     * @return View Halaman dashboard.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user(); // pengguna yang sedang login

        if ($user->adalahPetugas()) { // petugas dan petugas utama
            return view('dashboard.petugas', [
                ...$this->dashboardService->ringkasanPetugas((string) $request->query('periode', 'semua')), // isi laporan
                'pilihanPeriode' => DashboardService::PERIODE,
            ]);
        }

        $anggota = $user->anggota; // data anggota milik akun ini
        abort_if($anggota === null, 403, 'Akun ini belum terhubung dengan data anggota.'); // akun anggota tanpa data anggota

        return view('dashboard.anggota', [
            'anggota' => $anggota,
            'pinjaman' => $this->dashboardService->pinjamanBerjalan($anggota), // koleksi yang belum kembali
            'rekomendasi' => $this->dashboardService->rekomendasi($anggota), // koleksi yang mungkin diminati
        ]);
    }
}
