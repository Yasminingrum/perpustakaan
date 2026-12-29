<?php

namespace App\Repositories\Eloquent;

use App\Exceptions\StokHabisException;
use App\Exceptions\SudahDikembalikanException;
use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Repositories\Interfaces\PeminjamanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi akses data peminjaman dengan Eloquent dan MySQL.
 *
 * Pemeriksaan stok dijalankan di sini karena harus berada di transaksi yang sama dengan penyimpanan (BAB 5.2.1).
 */
class EloquentPeminjamanRepository implements PeminjamanRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function daftar(int $perHalaman, array $filter = []): LengthAwarePaginator
    {
        $cari = trim((string) ($filter['cari'] ?? '')); // nomor atau nama anggota
        $status = $filter['status'] ?? null; // dipinjam, terlambat, selesai, atau null
        $hariIni = today()->toDateString();
        $belumKembali = fn (Builder $detail) => $detail->whereNull('tanggal_kembali'); // detail yang belum kembali

        return Peminjaman::query()
            ->when($cari !== '', function (Builder $query) use ($cari): void { // cari menurut anggota
                $pola = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari).'%';
                $query->whereHas('anggota', fn (Builder $anggota) => $anggota->where(fn (Builder $syarat) => $syarat
                    ->where('nomor_anggota', 'like', $pola) // nomor memuat kata
                    ->orWhere('nama', 'like', $pola))); // atau nama memuat kata
            })
            ->when($status === 'selesai', fn (Builder $query) => $query->whereDoesntHave('detail', $belumKembali)) // semua sudah kembali
            ->when($status === 'dipinjam', fn (Builder $query) => $query->whereHas('detail', $belumKembali)
                ->where('tanggal_harus_kembali', '>=', $hariIni)) // belum kembali, belum lewat
            ->when($status === 'terlambat', fn (Builder $query) => $query->whereHas('detail', $belumKembali)
                ->where('tanggal_harus_kembali', '<', $hariIni)) // belum kembali, sudah lewat
            ->with('anggota') // muat anggota sekaligus agar tidak terjadi query N+1
            ->withCount([
                'detail as koleksi_count', // jumlah koleksi di setiap peminjaman
                'detail as belum_kembali_count' => function (Builder $detail): void {
                    $detail->whereNull('tanggal_kembali'); // jumlah yang belum kembali, untuk status
                },
            ])
            ->orderByDesc('tanggal_pinjam') // terbaru di atas (FR-10)
            ->orderByDesc('id') // urutan tetap jika tanggalnya sama
            ->paginate($perHalaman) // bagi per halaman
            ->withQueryString(); // pertahankan parameter alamat di tautan halaman
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, array $koleksiIds): Peminjaman
    {
        $koleksiIds = array_values(array_unique(array_map('intval', $koleksiIds))); // id unik berupa angka

        return DB::transaction(function () use ($data, $koleksiIds): Peminjaman { // BEGIN; galat apa pun → ROLLBACK
            $koleksi = Koleksi::query()
                ->whereIn('id', $koleksiIds) // koleksi yang dipilih
                ->orderBy('id') // urutan kunci tetap untuk mencegah deadlock
                ->lockForUpdate() // SELECT ... FOR UPDATE: petugas lain menunggu sampai transaksi ini selesai
                ->get();

            if ($koleksi->count() !== count($koleksiIds)) { // ada id koleksi yang tidak ditemukan
                $hilang = array_diff($koleksiIds, $koleksi->modelKeys()); // id yang tidak ada di basis data
                throw (new ModelNotFoundException)->setModel(Koleksi::class, array_values($hilang));
            }

            $dipinjam = DetailPeminjaman::query()
                ->whereIn('koleksi_id', $koleksiIds) // hanya koleksi yang dipilih
                ->whereNull('tanggal_kembali') // eksemplar yang belum kembali
                ->groupBy('koleksi_id') // dikelompokkan per koleksi
                ->selectRaw('koleksi_id, COUNT(*) AS jumlah') // jumlah per koleksi
                ->pluck('jumlah', 'koleksi_id'); // [koleksi_id => jumlah]

            $judulHabis = $koleksi
                ->filter(fn (Koleksi $item): bool => $item->stok - (int) ($dipinjam[$item->id] ?? 0) < 1) // tersedia < 1
                ->pluck('judul') // ambil judulnya
                ->values()
                ->all();

            if ($judulHabis !== []) { // ada koleksi yang habis
                throw new StokHabisException($judulHabis); // transaksi dibatalkan, tidak ada data tersimpan
            }

            $peminjaman = Peminjaman::query()->create($data); // INSERT peminjaman

            foreach ($koleksiIds as $koleksiId) { // loop setiap koleksi
                $peminjaman->koleksi()->attach($koleksiId); // INSERT detail_peminjaman
            }

            return $peminjaman; // COMMIT dijalankan saat closure selesai tanpa galat
        });
    }

    /**
     * {@inheritDoc}
     */
    public function kembalikan(Peminjaman $peminjaman, array $koleksiIds, string $tanggalKembali, int $petugasId): Peminjaman
    {
        $koleksiIds = array_values(array_unique(array_map('intval', $koleksiIds))); // id unik berupa angka

        DB::transaction(function () use ($peminjaman, $koleksiIds, $tanggalKembali, $petugasId): void { // BEGIN
            $jumlahBerubah = DetailPeminjaman::query()
                ->where('peminjaman_id', $peminjaman->id) // hanya detail peminjaman ini
                ->whereIn('koleksi_id', $koleksiIds) // koleksi yang dicentang
                ->whereNull('tanggal_kembali') // hanya yang belum kembali
                ->update([
                    'tanggal_kembali' => $tanggalKembali, // isi tanggal kembali
                    'petugas_pengembalian_id' => $petugasId, // isi petugas penerima
                ]);

            if ($jumlahBerubah !== count($koleksiIds)) { // ada koleksi yang sudah dikembalikan sebelumnya
                throw new SudahDikembalikanException; // ROLLBACK, tanggal kembali pertama tidak berubah
            }
        }); // COMMIT

        return $peminjaman->refresh(); // muat ulang data terbaru
    }

    /**
     * {@inheritDoc}
     */
    public function rincian(Peminjaman $peminjaman): Peminjaman
    {
        return $peminjaman->load([
            'anggota', // anggota peminjam
            'petugas', // petugas pencatat
            'detail' => fn ($detail) => $detail->orderBy('koleksi_id'), // detail diurutkan agar tetap
            'detail.koleksi', // koleksi setiap detail
            'detail.petugasPengembalian', // petugas penerima setiap detail
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function milikAnggota(Anggota $anggota): Collection
    {
        return Peminjaman::query()
            ->where('anggota_id', $anggota->id) // hanya milik anggota ini (FR-31)
            ->with([
                'detail' => fn ($detail) => $detail->orderBy('koleksi_id'), // urutan detail tetap
                'detail.koleksi', // judul koleksi
            ])
            ->orderByDesc('tanggal_pinjam') // terbaru di atas (indeks anggota_id, tanggal_pinjam)
            ->orderByDesc('id')
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function terlambat(int $batas): Collection
    {
        return $this->queryTerlambat()
            ->with([
                'anggota', // anggota peminjam
                'detail' => fn ($detail) => $detail->whereNull('tanggal_kembali')->orderBy('koleksi_id'), // yang belum kembali saja
                'detail.koleksi', // judul koleksi yang belum kembali
            ])
            ->orderBy('tanggal_harus_kembali') // paling lama terlambat di atas
            ->orderBy('id')
            ->limit($batas)
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function ringkasan(): array
    {
        return [
            'eksemplar_dipinjam' => DetailPeminjaman::query()->whereNull('tanggal_kembali')->count(), // memakai indeks tanggal_kembali
            'peminjaman_terlambat' => $this->queryTerlambat()->count(), // peminjaman, bukan eksemplar
        ];
    }

    /**
     * Query peminjaman yang masih memiliki koleksi belum kembali setelah tanggal harus kembali.
     *
     * @return Builder<Peminjaman> Query peminjaman terlambat.
     */
    private function queryTerlambat(): Builder
    {
        return Peminjaman::query()
            ->where('tanggal_harus_kembali', '<', today()->toDateString()) // sudah lewat tanggal harus kembali
            ->whereHas('detail', fn (Builder $detail) => $detail->whereNull('tanggal_kembali')); // masih ada yang belum kembali
    }

    /**
     * {@inheritDoc}
     */
    public function jumlahSejak(?string $sejak): array
    {
        $transaksi = Peminjaman::query()
            ->when($sejak !== null, fn (Builder $query) => $query->where('tanggal_pinjam', '>=', $sejak)); // dalam periode

        $eksemplar = DetailPeminjaman::query()
            ->when($sejak !== null, fn (Builder $query) => $query
                ->whereHas('peminjaman', fn (Builder $peminjaman) => $peminjaman->where('tanggal_pinjam', '>=', $sejak)));

        return [
            'transaksi' => $transaksi->count(), // jumlah peminjaman
            'eksemplar' => $eksemplar->count(), // jumlah koleksi yang dipinjam
        ];
    }
}
