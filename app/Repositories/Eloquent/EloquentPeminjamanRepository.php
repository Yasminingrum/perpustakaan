<?php

namespace App\Repositories\Eloquent;

use App\Enums\AksiRiwayat;
use App\Exceptions\PeminjamanTerkunciException;
use App\Exceptions\StokHabisException;
use App\Exceptions\SudahDikembalikanException;
use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Models\RiwayatPeminjaman;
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
            $this->kunciDanPeriksaStok($koleksiIds); // stok diperiksa setelah baris koleksi dikunci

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

    /**
     * {@inheritDoc}
     */
    public function ubah(Peminjaman $peminjaman, array $data, array $koleksiIds, int $petugasId, string $alasan): bool
    {
        $koleksiIds = array_values(array_unique(array_map('intval', $koleksiIds))); // id unik berupa angka

        return DB::transaction(function () use ($peminjaman, $data, $koleksiIds, $petugasId, $alasan): bool { // BEGIN
            $detailLama = $this->kunciTanpaPengembalian($peminjaman); // tolak jika sudah ada yang kembali
            $sebelum = $this->ringkas($peminjaman); // isi sebelum diubah

            $idLama = $detailLama->pluck('koleksi_id')->map(fn ($id): int => (int) $id)->all();
            $idBaru = array_values(array_diff($koleksiIds, $idLama)); // koleksi yang ditambahkan
            $idDibuang = array_values(array_diff($idLama, $koleksiIds)); // koleksi yang dikeluarkan

            $this->kunciDanPeriksaStok($idBaru); // hanya koleksi tambahan yang perlu stok

            $peminjaman->fill($data); // anggota, tanggal pinjam, tanggal harus kembali
            $peminjaman->save(); // UPDATE peminjaman (tidak ada query jika tidak berubah)

            if ($idDibuang !== []) {
                $peminjaman->detail()->whereIn('koleksi_id', $idDibuang)->delete(); // DELETE detail yang dikeluarkan
            }

            foreach ($idBaru as $koleksiId) {
                $peminjaman->koleksi()->attach($koleksiId); // INSERT detail baru
            }

            $sesudah = $this->ringkas($peminjaman->refresh()); // isi sesudah diubah

            if ($sesudah === $sebelum) { // tidak ada yang berubah: tidak perlu dicatat
                return false;
            }

            RiwayatPeminjaman::query()->create([ // catat perubahan
                'peminjaman_id' => $peminjaman->id,
                'petugas_id' => $petugasId,
                'aksi' => AksiRiwayat::UBAH,
                'alasan' => $alasan,
                'sebelum' => $sebelum,
                'sesudah' => $sesudah,
            ]);

            return true; // COMMIT
        });
    }

    /**
     * {@inheritDoc}
     */
    public function batalkan(Peminjaman $peminjaman, int $petugasId, string $alasan): void
    {
        DB::transaction(function () use ($peminjaman, $petugasId, $alasan): void { // BEGIN
            $this->kunciTanpaPengembalian($peminjaman); // tolak jika sudah ada yang kembali

            RiwayatPeminjaman::query()->create([ // catat isi peminjaman sebelum dihapus
                'peminjaman_id' => $peminjaman->id,
                'petugas_id' => $petugasId,
                'aksi' => AksiRiwayat::BATAL,
                'alasan' => $alasan,
                'sebelum' => $this->ringkas($peminjaman),
                'sesudah' => null,
            ]);

            $peminjaman->detail()->delete(); // DELETE detail lebih dulu karena FK
            $peminjaman->delete(); // DELETE peminjaman; stok kembali tersedia
        }); // COMMIT
    }

    /**
     * {@inheritDoc}
     */
    public function riwayat(Peminjaman $peminjaman): Collection
    {
        return RiwayatPeminjaman::query()
            ->with('petugas')
            ->where('peminjaman_id', $peminjaman->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function semuaRiwayat(int $perHalaman): LengthAwarePaginator
    {
        return RiwayatPeminjaman::query()
            ->with(['petugas', 'peminjaman']) // peminjaman kosong jika sudah dibatalkan
            ->orderByDesc('created_at') // terbaru di atas
            ->orderByDesc('id')
            ->paginate($perHalaman);
    }

    /**
     * Mengunci baris peminjaman dan detailnya, lalu menolak jika sudah ada koleksi yang kembali.
     *
     * Detail ikut dikunci agar pengembalian yang berjalan bersamaan menunggu sampai transaksi ini selesai.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang akan diubah.
     * @return Collection<int, DetailPeminjaman> Detail peminjaman yang terkunci.
     *
     * @throws PeminjamanTerkunciException Jika sudah ada pengembalian.
     */
    private function kunciTanpaPengembalian(Peminjaman $peminjaman): Collection
    {
        Peminjaman::query()->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail(); // SELECT ... FOR UPDATE

        $detail = DetailPeminjaman::query()
            ->where('peminjaman_id', $peminjaman->id)
            ->orderBy('koleksi_id')
            ->lockForUpdate()
            ->get();

        if ($detail->contains(fn (DetailPeminjaman $item): bool => $item->tanggal_kembali !== null)) { // sudah ada yang kembali
            throw new PeminjamanTerkunciException;
        }

        return $detail->toBase();
    }

    /**
     * Mengunci baris koleksi lalu memastikan semuanya ada dan masih tersedia.
     *
     * @param  list<int>  $koleksiIds  Id koleksi yang akan dipinjam.
     *
     * @throws ModelNotFoundException Jika ada id koleksi yang tidak ditemukan.
     * @throws StokHabisException Jika salah satu koleksi habis.
     */
    private function kunciDanPeriksaStok(array $koleksiIds): void
    {
        if ($koleksiIds === []) { // tidak ada yang perlu diperiksa
            return;
        }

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
    }

    /**
     * Ringkasan isi peminjaman dalam bentuk teks untuk riwayat.
     *
     * @param  Peminjaman  $peminjaman  Peminjaman yang diringkas.
     * @return array{anggota: string, tanggal_pinjam: string, tanggal_harus_kembali: string, koleksi: list<string>} Isi peminjaman.
     */
    private function ringkas(Peminjaman $peminjaman): array
    {
        $peminjaman->load(['anggota', 'koleksi' => fn ($koleksi) => $koleksi->orderBy('koleksi.kode')]); // data terbaru

        return [
            'anggota' => $peminjaman->anggota->label(),
            'tanggal_pinjam' => $peminjaman->tanggal_pinjam->format('d/m/Y'),
            'tanggal_harus_kembali' => $peminjaman->tanggal_harus_kembali->format('d/m/Y'),
            'koleksi' => $peminjaman->koleksi->map(fn (Koleksi $koleksi): string => $koleksi->label())->values()->all(),
        ];
    }
}
