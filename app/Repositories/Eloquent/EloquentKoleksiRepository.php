<?php

namespace App\Repositories\Eloquent;

use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Repositories\Interfaces\KoleksiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Implementasi akses data koleksi dengan Eloquent dan MySQL.
 */
class EloquentKoleksiRepository implements KoleksiRepositoryInterface
{
    /** Subquery jumlah eksemplar yang belum kembali untuk setiap baris koleksi (BAB 7.4). */
    private const SQL_DIPINJAM = '(SELECT COUNT(*) FROM detail_peminjaman AS d WHERE d.koleksi_id = koleksi.id AND d.tanggal_kembali IS NULL)';

    /**
     * {@inheritDoc}
     */
    public function daftar(array $filter, int $perHalaman): LengthAwarePaginator
    {
        $cari = trim((string) ($filter['cari'] ?? '')); // buang spasi di awal dan akhir kata kunci
        $jenis = $filter['jenis'] ?? null; // id jenis, null berarti semua jenis
        $tahun = $filter['tahun'] ?? null; // tahun terbit, null berarti semua tahun
        $ketersediaan = $filter['ketersediaan'] ?? null; // "tersedia", "habis", atau null

        return Koleksi::query()
            ->with('jenis') // muat jenis sekaligus agar tidak terjadi query N+1
            ->denganJumlahDipinjam() // tambahkan dipinjam_count dengan withCount (tanpa N+1)
            ->when($cari !== '', function (Builder $query) use ($cari): void { // syarat hanya jika kata kunci diisi
                $pola = '%'.$this->lolosLike($cari).'%'; // cari kata di tengah teks
                $query->where(function (Builder $syarat) use ($pola): void {
                    $syarat->where('judul', 'like', $pola) // judul memuat kata
                        ->orWhere('pengarang', 'like', $pola); // atau pengarang memuat kata
                });
            })
            ->when($jenis !== null, fn (Builder $query) => $query->where('jenis_koleksi_id', $jenis)) // filter jenis
            ->when($tahun !== null, fn (Builder $query) => $query->where('tahun', $tahun)) // filter tahun
            ->when($ketersediaan === 'tersedia', fn (Builder $query) => $this->hanyaTersedia($query)) // stok > dipinjam
            ->when($ketersediaan === 'habis', fn (Builder $query) => $query->whereRaw('koleksi.stok <= '.self::SQL_DIPINJAM)) // stok habis
            ->orderBy('judul') // urut menurut judul (memakai indeks judul)
            ->orderBy('kode') // urutan tetap jika judulnya sama
            ->paginate($perHalaman) // LIMIT 10 dan hitung jumlah total
            ->withQueryString(); // tautan halaman membawa kata kunci dan filter
    }

    /**
     * {@inheritDoc}
     */
    public function semua(): Collection
    {
        return Koleksi::query()
            ->with('jenis') // nama jenis untuk ekspor dan pilihan
            ->denganJumlahDipinjam() // jumlah dipinjam untuk stok tersedia
            ->orderBy('judul') // urut menurut judul
            ->orderBy('kode')
            ->get()
            ->toBase(); // ubah ke Collection biasa
    }

    /**
     * {@inheritDoc}
     */
    public function jumlah(): int
    {
        return Koleksi::query()->count(); // SELECT COUNT(*)
    }

    /**
     * {@inheritDoc}
     */
    public function daftarTahun(): array
    {
        return Koleksi::query()
            ->whereNotNull('tahun') // koleksi tanpa tahun tidak masuk pilihan
            ->distinct() // setiap tahun sekali saja
            ->orderByDesc('tahun') // tahun terbaru di atas
            ->pluck('tahun')
            ->map(fn (mixed $tahun): int => (int) $tahun) // pastikan berupa angka
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    public function terpopuler(Anggota $anggota, int $batas): Collection
    {
        return $this->bisaDirekomendasikan($anggota)
            ->withCount('detailPeminjaman as total_dipinjam') // berapa kali pernah dipinjam siapa pun
            ->whereHas('detailPeminjaman') // hanya koleksi yang pernah dipinjam
            ->orderByDesc('total_dipinjam') // paling sering dipinjam di atas
            ->orderBy('judul') // jumlah sama: urut judul
            ->orderBy('id')
            ->limit($batas)
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function terbaru(Anggota $anggota, int $batas): Collection
    {
        return $this->bisaDirekomendasikan($anggota)
            ->orderByDesc('created_at') // paling baru ditambahkan di atas
            ->orderByDesc('id') // waktu sama (misalnya dari seeder): id terbesar lebih baru
            ->limit($batas)
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function cariKode(string $kode): ?Koleksi
    {
        return Koleksi::query()->where('kode', $kode)->first(); // memakai indeks unik kode
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, ?Koleksi $koleksi = null): Koleksi
    {
        $koleksi ??= new Koleksi; // koleksi baru jika tidak diberikan
        $koleksi->fill($data); // isi hanya kolom di $fillable
        $koleksi->save(); // INSERT atau UPDATE

        return $koleksi->load('jenis'); // sertakan jenisnya untuk ditampilkan
    }

    /**
     * {@inheritDoc}
     */
    public function hapus(Koleksi $koleksi): void
    {
        $koleksi->delete(); // DELETE koleksi
    }

    /**
     * {@inheritDoc}
     */
    public function pernahDipinjam(Koleksi $koleksi): bool
    {
        return DetailPeminjaman::query()->where('koleksi_id', $koleksi->id)->exists(); // SELECT EXISTS
    }

    /**
     * {@inheritDoc}
     */
    public function jumlahDipinjam(Koleksi $koleksi): int
    {
        return DetailPeminjaman::query()
            ->where('koleksi_id', $koleksi->id) // detail koleksi ini
            ->whereNull('tanggal_kembali') // yang belum kembali
            ->count();
    }

    /**
     * Query dasar rekomendasi: koleksi yang masih tersedia dan belum pernah dipinjam anggota itu.
     *
     * @param  Anggota  $anggota  Anggota yang diberi rekomendasi.
     * @return Builder<Koleksi> Query yang dapat ditambah urutan.
     */
    private function bisaDirekomendasikan(Anggota $anggota): Builder
    {
        $query = Koleksi::query()
            ->with('jenis') // nama jenis untuk kartu rekomendasi
            ->denganJumlahDipinjam() // jumlah dipinjam untuk stok tersedia
            ->whereDoesntHave('peminjaman', function (Builder $peminjaman) use ($anggota): void {
                $peminjaman->where('peminjaman.anggota_id', $anggota->id); // belum pernah dipinjam anggota ini
            });

        return $this->hanyaTersedia($query); // masih ada eksemplar yang dapat dipinjam
    }

    /**
     * Menambahkan syarat stok tersedia lebih dari 0.
     *
     * @param  Builder<Koleksi>  $query  Query koleksi.
     * @return Builder<Koleksi> Query dengan syarat tersedia.
     */
    private function hanyaTersedia(Builder $query): Builder
    {
        return $query->whereRaw('koleksi.stok > '.self::SQL_DIPINJAM); // stok lebih banyak dari yang belum kembali
    }

    /**
     * Meloloskan karakter khusus LIKE (% dan _) agar dicari sebagai teks biasa.
     *
     * @param  string  $teks  Kata kunci dari pengguna.
     * @return string Kata kunci yang aman dipakai di pola LIKE.
     */
    private function lolosLike(string $teks): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $teks); // tambahkan garis miring terbalik
    }

    /**
     * {@inheritDoc}
     */
    public function cari(string $kata, int $batas): Collection
    {
        $kata = trim($kata); // buang spasi di tepi
        $pola = '%'.$this->lolosLike($kata).'%'; // kata di mana saja

        return Koleksi::query()
            ->denganJumlahDipinjam() // untuk menampilkan jumlah tersedia
            ->where(function (Builder $syarat) use ($pola): void {
                $syarat->where('kode', 'like', $pola) // kode memuat kata
                    ->orWhere('judul', 'like', $pola) // judul memuat kata
                    ->orWhere('pengarang', 'like', $pola); // pengarang memuat kata
            })
            ->orderByRaw('kode = ? DESC', [$kata]) // kode yang sama persis di atas
            ->orderBy('judul')
            ->orderBy('kode')
            ->limit($batas)
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function temukanBanyak(array $ids): Collection
    {
        if ($ids === []) { // tidak ada yang dicari
            return collect();
        }

        $koleksi = Koleksi::query()->denganJumlahDipinjam()->whereIn('id', $ids)->get()->keyBy('id'); // satu query

        return collect($ids)
            ->map(fn (int $id): ?Koleksi => $koleksi->get($id)) // ikuti urutan id
            ->filter() // buang id yang tidak ditemukan
            ->values();
    }

    /**
     * {@inheritDoc}
     */
    public function totalEksemplar(): int
    {
        return (int) Koleksi::query()->sum('stok'); // SELECT SUM(stok)
    }

    /**
     * {@inheritDoc}
     */
    public function palingSeringDipinjam(int $batas, ?string $sejak): Collection
    {
        $dalamPeriode = function (Builder $detail) use ($sejak): void { // detail yang dihitung
            if ($sejak !== null) { // hanya peminjaman sejak tanggal awal
                $detail->whereHas('peminjaman', fn (Builder $peminjaman) => $peminjaman->where('tanggal_pinjam', '>=', $sejak));
            }
        };

        return Koleksi::query()
            ->with('jenis') // nama jenis untuk tabel laporan
            ->withCount(['detailPeminjaman as total_dipinjam' => $dalamPeriode]) // berapa kali dipinjam
            ->whereHas('detailPeminjaman', $dalamPeriode) // hanya yang pernah dipinjam dalam periode
            ->orderByDesc('total_dipinjam') // terbanyak di atas
            ->orderBy('judul') // jumlah sama: urut judul
            ->orderBy('id')
            ->limit($batas)
            ->get()
            ->toBase();
    }
}
