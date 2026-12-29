<?php

namespace App\Models;

use Database\Factories\KoleksiFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data koleksi perpustakaan. Stok tersedia dihitung, tidak disimpan (BAB 7.4).
 *
 * @property int $id
 * @property string $kode
 * @property string $judul
 * @property string $pengarang
 * @property string|null $penerbit
 * @property int|null $tahun
 * @property int $jenis_koleksi_id
 * @property int $stok
 * @property int|null $dipinjam_count Jumlah eksemplar yang belum kembali, diisi oleh scope denganJumlahDipinjam().
 * @property int|null $total_dipinjam Berapa kali pernah dipinjam, diisi oleh withCount() pada laporan dan rekomendasi.
 * @property-read JenisKoleksi $jenis
 */
class Koleksi extends ModelPerpustakaan
{
    /** @use HasFactory<KoleksiFactory> */
    use HasFactory;

    /**
     * Nama tabel koleksi.
     *
     * @var string
     */
    protected $table = 'koleksi';

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'judul',
        'pengarang',
        'penerbit',
        'tahun',
        'jenis_koleksi_id',
        'stok',
    ];

    /**
     * Konversi tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_koleksi_id' => 'integer', // id jenis sebagai angka
            'tahun' => 'integer', // tahun sebagai angka
            'stok' => 'integer', // stok sebagai angka
        ];
    }

    /**
     * Label koleksi, misalnya "K001 – Dasar Pemrograman".
     *
     * @return string Kode dan judul koleksi.
     */
    public function label(): string
    {
        return $this->kode.' – '.$this->judul; // gabungkan kode dan judul
    }

    /**
     * Menghitung stok tersedia: stok dikurangi eksemplar yang belum kembali (FR-11).
     *
     * Jika jumlah dipinjam sudah dimuat dengan withCount(), nilai itu dipakai sehingga tidak ada query tambahan.
     *
     * @return int Jumlah eksemplar yang dapat dipinjam, tidak pernah negatif.
     */
    public function tersedia(): int
    {
        $dipinjam = $this->dipinjam_count // pakai hasil withCount bila ada
            ?? $this->detailPeminjaman()->whereNull('tanggal_kembali')->count(); // jika tidak, hitung dengan query

        return max(0, $this->stok - (int) $dipinjam); // stok tersedia tidak boleh kurang dari 0
    }

    /**
     * Jenis koleksi ini, misalnya Buku atau CD.
     *
     * @return BelongsTo<JenisKoleksi, $this>
     */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisKoleksi::class, 'jenis_koleksi_id'); // setiap koleksi memiliki tepat satu jenis
    }

    /**
     * Peminjaman yang memuat koleksi ini.
     *
     * @return BelongsToMany<Peminjaman, $this, DetailPeminjaman, 'pivot'>
     */
    public function peminjaman(): BelongsToMany
    {
        return $this->belongsToMany(Peminjaman::class, 'detail_peminjaman') // tabel penghubung
            ->using(DetailPeminjaman::class) // pivot memakai model DetailPeminjaman
            ->withPivot(['tanggal_kembali', 'petugas_pengembalian_id']) // kolom tambahan di pivot
            ->withTimestamps(); // isi created_at dan updated_at
    }

    /**
     * Baris detail peminjaman koleksi ini, dipakai untuk menghitung jumlah dipinjam.
     *
     * @return HasMany<DetailPeminjaman, $this>
     */
    public function detailPeminjaman(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class); // lewat detail_peminjaman.koleksi_id
    }

    /**
     * Menambahkan kolom dipinjam_count (jumlah eksemplar yang belum kembali) ke query.
     *
     * @param  Builder<Koleksi>  $query  Query koleksi.
     */
    #[Scope]
    protected function denganJumlahDipinjam(Builder $query): void
    {
        $query->withCount(['detailPeminjaman as dipinjam_count' => function (Builder $detail): void {
            $detail->whereNull('tanggal_kembali'); // hanya yang belum kembali
        }]);
    }
}
