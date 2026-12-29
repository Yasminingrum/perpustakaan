<?php

namespace App\Http\Controllers;

use App\Exceptions\SudahDikembalikanException;
use App\Http\Requests\SimpanPengembalianRequest;
use App\Models\Peminjaman;
use App\Services\PengembalianService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;

/**
 * Mengatur alur pencatatan pengembalian (FR-13, FR-14, SD-2).
 */
class PengembalianController extends Controller
{
    /**
     * Menerima service melalui dependency injection.
     *
     * @param  PengembalianService  $pengembalianService  Aturan bisnis pengembalian.
     */
    public function __construct(private PengembalianService $pengembalianService) {}

    /**
     * Menyimpan pengembalian koleksi yang dicentang.
     *
     * @param  SimpanPengembalianRequest  $request  Isian yang sudah lolos validasi.
     * @param  Peminjaman  $peminjaman  Peminjaman yang koleksinya dikembalikan.
     * @return RedirectResponse Kembali ke rincian peminjaman.
     */
    public function store(SimpanPengembalianRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $data = $request->validated(); // data yang sudah benar

        try {
            $this->pengembalianService->catat(
                $peminjaman,
                array_map('intval', $data['koleksi_ids']),
                $data['tanggal_kembali'],
                (int) $request->user()->id, // petugas penerima
            );
        } catch (SudahDikembalikanException $e) { // ada koleksi yang sudah dikembalikan sebelumnya
            return back()->withInput()->withErrors(['koleksi_ids' => $e->getMessage()]);
        } catch (QueryException $e) { // galat basis data lain
            report($e); // catat rinciannya di log

            return back()->withInput()->with('galat', 'Pengembalian gagal disimpan. Silakan coba lagi.');
        }

        return redirect()
            ->route('peminjaman.show', $peminjaman) // tampilkan tanggal kembali dan status terbaru
            ->with('sukses', 'Pengembalian berhasil dicatat.');
    }
}
