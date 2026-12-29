<?php

namespace App\Http\Controllers;

use App\Exceptions\DataMasihDipakaiException;
use App\Http\Requests\SimpanAnggotaRequest;
use App\Models\Anggota;
use App\Services\AnggotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Mengatur alur pengelolaan anggota beserta akunnya (FR-20 sampai FR-22).
 */
class AnggotaController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  AnggotaService  $anggotaService  Aturan bisnis anggota.
     */
    public function __construct(private AnggotaService $anggotaService) {}

    /**
     * Menampilkan daftar anggota.
     *
     * @return View Halaman kelola anggota.
     */
    public function index(): View
    {
        return view('anggota.index', [
            'anggota' => $this->anggotaService->daftar(), // 10 anggota per halaman
        ]);
    }

    /**
     * Menampilkan form tambah anggota.
     *
     * @return View Form anggota kosong.
     */
    public function create(): View
    {
        return view('anggota.tambah', ['anggota' => new Anggota]); // objek kosong untuk form
    }

    /**
     * Menyimpan anggota baru beserta akunnya.
     *
     * @param  SimpanAnggotaRequest  $request  Isian yang sudah lolos validasi.
     * @return RedirectResponse Ke daftar anggota.
     */
    public function store(SimpanAnggotaRequest $request): RedirectResponse
    {
        $anggota = $this->anggotaService->simpan($request->validated()); // INSERT users dan anggota

        return redirect()->route('anggota.index')->with('sukses', "Anggota {$anggota->nomor_anggota} berhasil ditambahkan.");
    }

    /**
     * Menampilkan form ubah anggota.
     *
     * @param  Anggota  $anggota  Anggota yang diubah.
     * @return View Form anggota terisi.
     */
    public function edit(Anggota $anggota): View
    {
        return view('anggota.ubah', ['anggota' => $anggota->load('user')]); // muat akun untuk email
    }

    /**
     * Menyimpan perubahan anggota. Password lama tetap dipakai jika isian password kosong.
     *
     * @param  SimpanAnggotaRequest  $request  Isian yang sudah lolos validasi.
     * @param  Anggota  $anggota  Anggota yang diubah.
     * @return RedirectResponse Ke daftar anggota.
     */
    public function update(SimpanAnggotaRequest $request, Anggota $anggota): RedirectResponse
    {
        $this->anggotaService->simpan($request->validated(), $anggota); // UPDATE users dan anggota

        return redirect()->route('anggota.index')->with('sukses', "Anggota {$anggota->nomor_anggota} berhasil diubah.");
    }

    /**
     * Menghapus anggota yang belum pernah meminjam beserta akunnya.
     *
     * @param  Anggota  $anggota  Anggota yang dihapus.
     * @return RedirectResponse Ke daftar anggota dengan pesan berhasil atau penolakan.
     */
    public function destroy(Anggota $anggota): RedirectResponse
    {
        try {
            $this->anggotaService->hapus($anggota); // service memeriksa riwayat peminjaman
        } catch (DataMasihDipakaiException $e) { // memiliki catatan peminjaman
            return redirect()->route('anggota.index')->with('galat', $e->getMessage());
        }

        return redirect()->route('anggota.index')->with('sukses', 'Anggota berhasil dihapus.');
    }
}
