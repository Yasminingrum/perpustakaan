<?php

namespace App\Http\Controllers;

use App\Exceptions\DataMasihDipakaiException;
use App\Http\Requests\SimpanJenisKoleksiRequest;
use App\Models\JenisKoleksi;
use App\Services\JenisKoleksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengatur pengelolaan jenis koleksi oleh petugas (FR-21, FR-22, FR-23).
 */
class JenisKoleksiController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  JenisKoleksiService  $jenisKoleksiService  Aturan bisnis jenis koleksi.
     */
    public function __construct(private JenisKoleksiService $jenisKoleksiService) {}

    /**
     * Menampilkan daftar jenis koleksi, form tambah, dan form ubah di baris yang dipilih.
     *
     * @param  Request  $request  Permintaan dengan parameter ubah (id jenis) yang opsional.
     * @return View Halaman jenis koleksi.
     */
    public function index(Request $request): View
    {
        return view('jenis-koleksi.index', [
            'jenisKoleksi' => $this->jenisKoleksiService->daftar(), // urut nama, dengan jumlah koleksi
            'idDiubah' => $request->integer('ubah') ?: null, // baris yang sedang diubah
        ]);
    }

    /**
     * Menyimpan jenis koleksi baru.
     *
     * @param  SimpanJenisKoleksiRequest  $request  Isian yang sudah lolos validasi.
     * @return RedirectResponse Ke daftar jenis koleksi.
     */
    public function store(SimpanJenisKoleksiRequest $request): RedirectResponse
    {
        $jenis = $this->jenisKoleksiService->simpan($request->validated()); // INSERT jenis

        return redirect()->route('jenis-koleksi.index')->with('sukses', "Jenis {$jenis->nama} berhasil ditambahkan.");
    }

    /**
     * Menyimpan perubahan nama jenis koleksi.
     *
     * @param  SimpanJenisKoleksiRequest  $request  Isian yang sudah lolos validasi.
     * @param  JenisKoleksi  $jenisKoleksi  Jenis yang diubah.
     * @return RedirectResponse Ke daftar jenis koleksi.
     */
    public function update(SimpanJenisKoleksiRequest $request, JenisKoleksi $jenisKoleksi): RedirectResponse
    {
        $jenis = $this->jenisKoleksiService->simpan($request->validated(), $jenisKoleksi); // UPDATE jenis

        return redirect()->route('jenis-koleksi.index')->with('sukses', "Jenis {$jenis->nama} berhasil diubah.");
    }

    /**
     * Menghapus jenis koleksi yang tidak dipakai koleksi mana pun.
     *
     * @param  JenisKoleksi  $jenisKoleksi  Jenis yang dihapus.
     * @return RedirectResponse Ke daftar jenis koleksi dengan pesan berhasil atau penolakan.
     */
    public function destroy(JenisKoleksi $jenisKoleksi): RedirectResponse
    {
        try {
            $this->jenisKoleksiService->hapus($jenisKoleksi); // service memeriksa pemakaian
        } catch (DataMasihDipakaiException $e) { // masih ada koleksi berjenis ini
            return redirect()->route('jenis-koleksi.index')->with('galat', $e->getMessage());
        }

        return redirect()->route('jenis-koleksi.index')->with('sukses', 'Jenis koleksi berhasil dihapus.');
    }
}
