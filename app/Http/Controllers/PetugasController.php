<?php

namespace App\Http\Controllers;

use App\Exceptions\DataMasihDipakaiException;
use App\Http\Requests\SimpanPetugasRequest;
use App\Models\User;
use App\Services\PetugasService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengatur pengelolaan akun petugas oleh petugas utama (FR-27, FR-28, FR-29).
 */
class PetugasController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  PetugasService  $petugasService  Aturan bisnis akun petugas.
     */
    public function __construct(private PetugasService $petugasService) {}

    /**
     * Menampilkan daftar akun petugas.
     *
     * @return View Halaman kelola petugas.
     */
    public function index(): View
    {
        return view('petugas.index', [
            'petugas' => $this->petugasService->daftar(), // petugas utama dan petugas
        ]);
    }

    /**
     * Menampilkan form tambah petugas.
     *
     * @return View Form petugas kosong.
     */
    public function create(): View
    {
        return view('petugas.tambah', ['petugas' => new User]);
    }

    /**
     * Menyimpan akun petugas baru dengan peran petugas.
     *
     * @param  SimpanPetugasRequest  $request  Isian yang sudah lolos validasi.
     * @return RedirectResponse Ke daftar petugas.
     */
    public function store(SimpanPetugasRequest $request): RedirectResponse
    {
        $petugas = $this->petugasService->simpan($request->validated()); // INSERT akun

        return redirect()->route('petugas.index')->with('sukses', "Akun {$petugas->nama} berhasil ditambahkan.");
    }

    /**
     * Menampilkan form ubah petugas.
     *
     * @param  User  $petugas  Akun yang diubah.
     * @return View Form petugas terisi.
     */
    public function edit(User $petugas): View
    {
        abort_unless($petugas->adalahPetugas(), 404); // akun anggota tidak dikelola di sini

        return view('petugas.ubah', ['petugas' => $petugas]);
    }

    /**
     * Menyimpan perubahan akun petugas.
     *
     * @param  SimpanPetugasRequest  $request  Isian yang sudah lolos validasi.
     * @param  User  $petugas  Akun yang diubah.
     * @return RedirectResponse Ke daftar petugas.
     */
    public function update(SimpanPetugasRequest $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->adalahPetugas(), 404);

        $this->petugasService->simpan($request->validated(), $petugas); // UPDATE akun

        return redirect()->route('petugas.index')->with('sukses', "Akun {$petugas->nama} berhasil diubah.");
    }

    /**
     * Mengaktifkan atau menonaktifkan akun petugas.
     *
     * @param  Request  $request  Permintaan dari petugas utama.
     * @param  User  $petugas  Akun yang diubah statusnya.
     * @return RedirectResponse Ke daftar petugas.
     */
    public function ubahStatus(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->adalahPetugas(), 404);

        /** @var User $pengguna */
        $pengguna = $request->user(); // petugas utama yang sedang login

        try {
            $petugas = $this->petugasService->ubahStatus($petugas, $pengguna); // balik status aktif
        } catch (DomainException $e) { // akun sendiri
            return redirect()->route('petugas.index')->with('galat', $e->getMessage());
        }

        $status = $petugas->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('petugas.index')->with('sukses', "Akun {$petugas->nama} berhasil {$status}.");
    }

    /**
     * Menghapus akun petugas yang belum pernah mencatat transaksi.
     *
     * @param  Request  $request  Permintaan dari petugas utama.
     * @param  User  $petugas  Akun yang dihapus.
     * @return RedirectResponse Ke daftar petugas dengan pesan berhasil atau penolakan.
     */
    public function destroy(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->adalahPetugas(), 404);

        /** @var User $pengguna */
        $pengguna = $request->user();

        try {
            $this->petugasService->hapus($petugas, $pengguna); // service memeriksa akun sendiri dan riwayat
        } catch (DomainException|DataMasihDipakaiException $e) {
            return redirect()->route('petugas.index')->with('galat', $e->getMessage());
        }

        return redirect()->route('petugas.index')->with('sukses', 'Akun petugas berhasil dihapus.');
    }
}
