<?php

namespace App\Http\Controllers;

use App\Exceptions\DataMasihDipakaiException;
use App\Http\Requests\SimpanKoleksiRequest;
use App\Models\Koleksi;
use App\Services\JenisKoleksiService;
use App\Services\KoleksiCsvService;
use App\Services\KoleksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnexpectedValueException;

/**
 * Mengatur alur pengelolaan koleksi serta ekspor dan impor CSV (FR-16 sampai FR-20, FR-24 sampai FR-26).
 */
class KoleksiController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  KoleksiService  $koleksiService  Aturan bisnis koleksi.
     * @param  KoleksiCsvService  $csvService  Penulisan dan pembacaan CSV.
     * @param  JenisKoleksiService  $jenisKoleksiService  Pilihan jenis koleksi di form.
     */
    public function __construct(
        private KoleksiService $koleksiService,
        private KoleksiCsvService $csvService,
        private JenisKoleksiService $jenisKoleksiService,
    ) {}

    /**
     * Menampilkan daftar koleksi untuk dikelola.
     *
     * @param  Request  $request  Permintaan berisi parameter cari dan page.
     * @return View Halaman kelola koleksi.
     */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', '')); // kata kunci pencarian

        return view('koleksi.index', [
            'koleksi' => $this->koleksiService->daftar(['cari' => $cari]), // 10 koleksi per halaman
            'cari' => $cari,
        ]);
    }

    /**
     * Menampilkan form tambah koleksi.
     *
     * @return View Form koleksi kosong.
     */
    public function create(): View
    {
        return view('koleksi.tambah', [
            'koleksi' => new Koleksi(['stok' => 1]), // stok bawaan 1
            'jenisKoleksi' => $this->jenisKoleksiService->daftar(), // pilihan jenis dari tabel jenis_koleksi
        ]);
    }

    /**
     * Menyimpan koleksi baru.
     *
     * @param  SimpanKoleksiRequest  $request  Isian yang sudah lolos validasi.
     * @return RedirectResponse Ke daftar koleksi.
     */
    public function store(SimpanKoleksiRequest $request): RedirectResponse
    {
        $koleksi = $this->koleksiService->simpan($request->validated()); // INSERT koleksi

        return redirect()->route('koleksi.index')->with('sukses', "Koleksi {$koleksi->kode} berhasil ditambahkan.");
    }

    /**
     * Menampilkan form ubah koleksi.
     *
     * @param  Koleksi  $koleksi  Koleksi yang diubah.
     * @return View Form koleksi terisi.
     */
    public function edit(Koleksi $koleksi): View
    {
        return view('koleksi.ubah', [
            'koleksi' => $koleksi,
            'jenisKoleksi' => $this->jenisKoleksiService->daftar(),
        ]);
    }

    /**
     * Menyimpan perubahan koleksi.
     *
     * @param  SimpanKoleksiRequest  $request  Isian yang sudah lolos validasi.
     * @param  Koleksi  $koleksi  Koleksi yang diubah.
     * @return RedirectResponse Ke daftar koleksi.
     */
    public function update(SimpanKoleksiRequest $request, Koleksi $koleksi): RedirectResponse
    {
        $this->koleksiService->simpan($request->validated(), $koleksi); // stok diperiksa di service (FR-19)

        return redirect()->route('koleksi.index')->with('sukses', "Koleksi {$koleksi->kode} berhasil diubah.");
    }

    /**
     * Menghapus koleksi yang belum pernah dipinjam.
     *
     * @param  Koleksi  $koleksi  Koleksi yang dihapus.
     * @return RedirectResponse Ke daftar koleksi dengan pesan berhasil atau penolakan.
     */
    public function destroy(Koleksi $koleksi): RedirectResponse
    {
        try {
            $this->koleksiService->hapus($koleksi); // service memeriksa riwayat peminjaman
        } catch (DataMasihDipakaiException $e) { // sudah tercatat di peminjaman
            return redirect()->route('koleksi.index')->with('galat', $e->getMessage());
        }

        return redirect()->route('koleksi.index')->with('sukses', 'Koleksi berhasil dihapus.');
    }

    /**
     * Mengunduh seluruh koleksi sebagai berkas CSV (FR-23).
     *
     * @return StreamedResponse Berkas koleksi.csv.
     */
    public function ekspor(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $berkas = fopen('php://output', 'w'); // tulis langsung ke respons
            $this->csvService->ekspor($berkas); // tulis judul kolom dan seluruh koleksi
            fclose($berkas); // tutup berkas
        }, 'koleksi-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mengimpor koleksi dari berkas CSV yang diunggah (FR-24, FR-25, SD-6).
     *
     * @param  Request  $request  Permintaan berisi berkas.
     * @return RedirectResponse Ke daftar koleksi dengan ringkasan impor.
     */
    public function impor(Request $request): RedirectResponse
    {
        $request->validate([
            'berkas' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:2048'], // .csv, paling besar 2 MB
        ], [
            'berkas.required' => 'Pilih berkas CSV yang akan diimpor.',
            'berkas.file' => 'Berkas gagal diunggah.',
            'berkas.extensions' => 'Berkas harus berformat CSV.',
            'berkas.mimes' => 'Berkas harus berformat CSV.',
            'berkas.max' => 'Ukuran berkas paling besar 2 MB.',
        ]);

        try {
            $hasil = $this->csvService->impor($request->file('berkas')->getRealPath()); // baca dan simpan setiap baris
        } catch (UnexpectedValueException $e) { // judul kolom salah: tidak ada data tersimpan
            return redirect()->route('koleksi.index')->withErrors(['berkas' => $e->getMessage()]);
        }

        return redirect()->route('koleksi.index')->with('hasil_impor', $hasil->keArray()); // ringkasan impor
    }
}
