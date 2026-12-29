<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PeminjamanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan riwayat peminjaman milik anggota yang sedang login (FR-31, FR-32).
 */
class PinjamanSayaController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  PeminjamanService  $peminjamanService  Aturan bisnis peminjaman.
     */
    public function __construct(private PeminjamanService $peminjamanService) {}

    /**
     * Menampilkan seluruh peminjaman anggota beserta tanda segera jatuh tempo dan terlambat.
     *
     * @param  Request  $request  Permintaan dari anggota yang sudah login.
     * @return View Halaman pinjaman saya.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user(); // anggota yang sedang login
        $anggota = $user->anggota; // data anggota milik akun ini
        abort_if($anggota === null, 403, 'Akun ini belum terhubung dengan data anggota.');

        return view('pinjaman-saya.index', [
            'peminjaman' => $this->peminjamanService->milikAnggota($anggota), // hanya milik anggota ini
        ]);
    }
}
