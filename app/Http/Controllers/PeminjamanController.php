<?php

namespace App\Http\Controllers;

use App\Exceptions\StokHabisException;
use App\Http\Requests\SimpanPeminjamanRequest;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Services\AnggotaService;
use App\Services\KoleksiService;
use App\Services\PeminjamanService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengatur alur pencatatan dan daftar peminjaman (FR-06 sampai FR-12, SD-1).
 */
class PeminjamanController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  PeminjamanService  $peminjamanService  Aturan bisnis peminjaman.
     * @param  AnggotaService  $anggotaService  Untuk mengisi ulang anggota terpilih di form.
     * @param  KoleksiService  $koleksiService  Untuk mengisi ulang koleksi terpilih di form.
     */
    public function __construct(
        private PeminjamanService $peminjamanService,
        private AnggotaService $anggotaService,
        private KoleksiService $koleksiService,
    ) {}

    /** Pilihan filter status di daftar peminjaman. */
    public const STATUS = ['dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'selesai' => 'Selesai'];

    /**
     * Menampilkan daftar peminjaman dari yang terbaru, dengan pencarian anggota dan filter status.
     *
     * @param  Request  $request  Permintaan berisi parameter cari, status, dan page.
     * @return View Halaman daftar peminjaman.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $filter = [
            'cari' => trim((string) $request->query('cari', '')), // nomor atau nama anggota
            'status' => array_key_exists($status, self::STATUS) ? $status : null, // nilai lain diabaikan
        ];

        return view('peminjaman.index', [
            'peminjaman' => $this->peminjamanService->daftar($filter), // 10 baris per halaman
            'filter' => $filter,
            'adaFilter' => $filter['cari'] !== '' || $filter['status'] !== null,
            'pilihanStatus' => self::STATUS,
        ]);
    }

    /**
     * Menampilkan form pencatatan peminjaman.
     *
     * Anggota dan koleksi dicari sambil mengetik (PencarianController), sehingga form tidak memuat seluruh data.
     * Jika form dikembalikan karena galat, pilihan sebelumnya ditampilkan lagi.
     *
     * @return View Form peminjaman.
     */
    public function create(): View
    {
        $anggotaLama = (int) old('anggota_id'); // 0 jika belum ada
        $koleksiLama = array_values(array_unique(array_map('intval', array_filter((array) old('koleksi_ids', []), 'is_numeric'))));
        $anggota = $anggotaLama > 0 ? $this->anggotaService->temukan($anggotaLama) : null;

        return view('peminjaman.tambah', [
            'anggotaTerpilih' => $anggota !== null ? PencarianController::dataAnggota($anggota) : null,
            'koleksiTerpilih' => $this->koleksiService->temukanBanyak($koleksiLama)
                ->map(fn (Koleksi $koleksi): array => PencarianController::dataKoleksi($koleksi))->all(),
            'hariIni' => now()->toDateString(), // tanggal pinjam terisi hari ini
            'harusKembali' => $this->peminjamanService->hitungTanggalHarusKembali(now()), // tampilan awal, hanya dibaca
            'lamaPinjam' => Peminjaman::LAMA_PINJAM, // dipakai skrip form untuk menghitung ulang saat tanggal diubah
        ]);
    }

    /**
     * Menyimpan peminjaman baru.
     *
     * @param  SimpanPeminjamanRequest  $request  Isian form yang sudah lolos validasi.
     * @return RedirectResponse Ke bukti pencatatan, atau kembali ke form dengan pesan.
     */
    public function store(SimpanPeminjamanRequest $request): RedirectResponse
    {
        $data = $request->validated(); // data yang sudah benar

        try {
            $peminjaman = $this->peminjamanService->catat(
                (int) $data['anggota_id'],
                array_map('intval', $data['koleksi_ids']),
                $data['tanggal_pinjam'],
                (int) $request->user()->id, // petugas yang sedang login
            );
        } catch (StokHabisException $e) { // ada koleksi yang habis: tidak ada data tersimpan
            return back()->withInput()->withErrors(['koleksi_ids' => $e->getMessage()]);
        } catch (QueryException $e) { // galat basis data lain: transaksi sudah dibatalkan
            report($e); // catat rinciannya di log (RNF-09)

            return back()->withInput()->with('galat', 'Peminjaman gagal disimpan. Silakan coba lagi.');
        }

        return redirect()
            ->route('peminjaman.show', $peminjaman) // tampilkan bukti pencatatan
            ->with('sukses', 'Peminjaman berhasil dicatat.');
    }

    /**
     * Menampilkan rincian peminjaman beserta form pengembalian.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang ditampilkan.
     * @return View Halaman rincian.
     */
    public function show(Peminjaman $peminjaman): View
    {
        return view('peminjaman.rincian', [
            'peminjaman' => $this->peminjamanService->rincian($peminjaman), // muat relasi sekaligus
            'hariIni' => now()->toDateString(), // tanggal kembali terisi hari ini
        ]);
    }
}
