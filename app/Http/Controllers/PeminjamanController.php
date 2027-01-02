<?php

namespace App\Http\Controllers;

use App\Exceptions\PeminjamanTerkunciException;
use App\Exceptions\StokHabisException;
use App\Http\Requests\BatalkanPeminjamanRequest;
use App\Http\Requests\SimpanPeminjamanRequest;
use App\Http\Requests\UbahPeminjamanRequest;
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
        return view('peminjaman.tambah', [
            ...$this->pilihanForm(null, []), // pilihan sebelumnya jika form dikembalikan karena galat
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
     * Menampilkan rincian peminjaman beserta form pengembalian, tombol ubah/batalkan, dan riwayat perubahan.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang ditampilkan.
     * @return View Halaman rincian.
     */
    public function show(Peminjaman $peminjaman): View
    {
        return view('peminjaman.rincian', [
            'peminjaman' => $this->peminjamanService->rincian($peminjaman), // muat relasi sekaligus
            'riwayat' => $this->peminjamanService->riwayat($peminjaman), // perubahan sebelumnya
            'hariIni' => now()->toDateString(), // tanggal kembali terisi hari ini
        ]);
    }

    /**
     * Menampilkan form ubah peminjaman, terisi anggota, koleksi, dan tanggal saat ini.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang diubah.
     * @return View|RedirectResponse Form ubah, atau kembali ke rincian jika sudah ada pengembalian.
     */
    public function edit(Peminjaman $peminjaman): View|RedirectResponse
    {
        $peminjaman = $this->peminjamanService->rincian($peminjaman); // detail dan koleksinya

        if (! $peminjaman->bisaDiubah()) { // sudah ada koleksi yang kembali
            return redirect()->route('peminjaman.show', $peminjaman)->with('galat', (new PeminjamanTerkunciException)->getMessage());
        }

        $koleksiSekarang = $peminjaman->detail->pluck('koleksi_id')->map(fn ($id): int => (int) $id)->all();

        return view('peminjaman.ubah', [
            'peminjaman' => $peminjaman,
            ...$this->pilihanForm($peminjaman->anggota_id, $koleksiSekarang), // isian lama, atau isi peminjaman saat ini
            'koleksiMilikPeminjaman' => $koleksiSekarang, // tetap boleh dipilih walaupun stoknya terpakai peminjaman ini
            'hariIni' => now()->toDateString(), // batas tanggal pinjam
            'tanggalPinjam' => $peminjaman->tanggal_pinjam->toDateString(), // isi awal tanggal pinjam
            'harusKembali' => $peminjaman->tanggal_harus_kembali,
            'lamaPinjam' => Peminjaman::LAMA_PINJAM,
        ]);
    }

    /**
     * Menyimpan perubahan peminjaman dan mencatatnya di riwayat.
     *
     * @param  UbahPeminjamanRequest  $request  Isian yang sudah lolos validasi.
     * @param  Peminjaman  $peminjaman  Peminjaman yang diubah.
     * @return RedirectResponse Ke rincian peminjaman, atau kembali ke form dengan pesan.
     */
    public function update(UbahPeminjamanRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $data = $request->validated();

        try {
            $berubah = $this->peminjamanService->ubah(
                $peminjaman,
                (int) $data['anggota_id'],
                array_map('intval', $data['koleksi_ids']),
                $data['tanggal_pinjam'],
                (int) $request->user()->id, // petugas yang mengubah
                $data['alasan'],
            );
        } catch (PeminjamanTerkunciException $e) { // ada pengembalian sejak form dibuka
            return redirect()->route('peminjaman.show', $peminjaman)->with('galat', $e->getMessage());
        } catch (StokHabisException $e) { // koleksi tambahan habis: tidak ada yang berubah
            return back()->withInput()->withErrors(['koleksi_ids' => $e->getMessage()]);
        }

        return redirect()->route('peminjaman.show', $peminjaman)
            ->with('sukses', $berubah ? 'Peminjaman berhasil diubah.' : 'Tidak ada perubahan.');
    }

    /**
     * Membatalkan peminjaman yang salah catat; isinya tetap tersimpan di riwayat.
     *
     * @param  BatalkanPeminjamanRequest  $request  Permintaan berisi alasan.
     * @param  Peminjaman  $peminjaman  Peminjaman yang dibatalkan.
     * @return RedirectResponse Ke daftar peminjaman, atau kembali ke rincian dengan pesan.
     */
    public function destroy(BatalkanPeminjamanRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        try {
            $this->peminjamanService->batalkan($peminjaman, (int) $request->user()->id, (string) $request->validated('alasan'));
        } catch (PeminjamanTerkunciException $e) {
            return redirect()->route('peminjaman.show', $peminjaman)
                ->with('galat', 'Peminjaman tidak dapat dibatalkan karena sudah ada koleksi yang dikembalikan.');
        }

        return redirect()->route('peminjaman.index')->with('sukses', 'Peminjaman berhasil dibatalkan.');
    }

    /**
     * Menampilkan seluruh riwayat perubahan dan pembatalan peminjaman.
     *
     * @return View Halaman riwayat.
     */
    public function riwayat(): View
    {
        return view('peminjaman.riwayat', [
            'riwayat' => $this->peminjamanService->semuaRiwayat(),
        ]);
    }

    /**
     * Anggota dan koleksi terpilih untuk form: dari isian sebelumnya jika form dikembalikan karena galat,
     * atau dari nilai bawaan.
     *
     * @param  int|null  $anggotaBawaan  Id anggota bawaan.
     * @param  list<int>  $koleksiBawaan  Id koleksi bawaan.
     * @return array{anggotaTerpilih: array{id: int, label: string, berjalan: int, terlambat: int}|null, koleksiTerpilih: list<array{id: int, kode: string, judul: string, pengarang: string, tersedia: int, stok: int}>}
     */
    private function pilihanForm(?int $anggotaBawaan, array $koleksiBawaan): array
    {
        $anggotaId = (int) (old('anggota_id') ?? $anggotaBawaan ?? 0); // isian lama, lalu bawaan; 0 jika tidak ada
        $koleksiIds = old('koleksi_ids') !== null
            ? array_values(array_unique(array_map('intval', array_filter((array) old('koleksi_ids'), 'is_numeric'))))
            : $koleksiBawaan;
        $anggota = $anggotaId > 0 ? $this->anggotaService->temukan($anggotaId) : null;

        return [
            'anggotaTerpilih' => $anggota !== null ? PencarianController::dataAnggota($anggota) : null,
            'koleksiTerpilih' => $this->koleksiService->temukanBanyak($koleksiIds)
                ->map(fn (Koleksi $koleksi): array => PencarianController::dataKoleksi($koleksi))->values()->all(),
        ];
    }
}
