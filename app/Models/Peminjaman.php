<?php

namespace App\Models;

use App\Enums\StatusPeminjaman;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PeminjamanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catatan peminjaman beserta tanggalnya.
 *
 * @property int $id
 * @property int $anggota_id
 * @property int $petugas_id
 * @property CarbonImmutable $tanggal_pinjam
 * @property CarbonImmutable $tanggal_harus_kembali
 * @property int|null $koleksi_count Jumlah koleksi, diisi oleh withCount().
 * @property int|null $belum_kembali_count Jumlah koleksi yang belum kembali, diisi oleh withCount().
 * @property-read Anggota $anggota
 * @property-read User $petugas
 */
class Peminjaman extends ModelPerpustakaan
{
    /** @use HasFactory<PeminjamanFactory> */
    use HasFactory;

    /** Lama pinjam dalam hari (soal FR.IA.02). */
    public const LAMA_PINJAM = 7;

    /** Sisa hari paling banyak agar pinjaman ditandai segera jatuh tempo (BAB 1.4). */
    public const BATAS_SEGERA = 2;

    /**
     * Nama tabel peminjaman.
     *
     * @var string
     */
    protected $table = 'peminjaman';

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'anggota_id',
        'petugas_id',
        'tanggal_pinjam',
        'tanggal_harus_kembali',
    ];

    /**
     * Konversi tipe kolom tanggal menjadi objek CarbonImmutable.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'immutable_date', // tanggal pinjam tanpa jam
            'tanggal_harus_kembali' => 'immutable_date', // tanggal harus kembali tanpa jam
        ];
    }

    /**
     * Label peminjaman, misalnya "Peminjaman #1 – A001 – Anggota Uji Satu".
     *
     * @return string Nomor peminjaman dan anggota peminjam.
     */
    public function label(): string
    {
        return 'Peminjaman #'.$this->id.' – '.$this->anggota->label(); // pakai label() milik Anggota
    }

    /**
     * Anggota yang meminjam.
     *
     * @return BelongsTo<Anggota, $this>
     */
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class); // lewat anggota_id
    }

    /**
     * Petugas yang mencatat peminjaman.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id'); // lewat petugas_id
    }

    /**
     * Koleksi yang dipinjam, beserta data pengembaliannya di pivot.
     *
     * @return BelongsToMany<Koleksi, $this, DetailPeminjaman, 'pivot'>
     */
    public function koleksi(): BelongsToMany
    {
        return $this->belongsToMany(Koleksi::class, 'detail_peminjaman') // tabel penghubung
            ->using(DetailPeminjaman::class) // pivot memakai model DetailPeminjaman
            ->withPivot(['tanggal_kembali', 'petugas_pengembalian_id']) // kolom tambahan di pivot
            ->withTimestamps(); // isi created_at dan updated_at
    }

    /**
     * Baris detail peminjaman, dipakai di halaman rincian.
     *
     * @return HasMany<DetailPeminjaman, $this>
     */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class); // lewat detail_peminjaman.peminjaman_id
    }

    /**
     * Menentukan status peminjaman (FR-15, BAB 7.4).
     *
     * @param  CarbonInterface|null  $hariIni  Tanggal acuan, bawaan hari ini.
     * @return StatusPeminjaman Dipinjam, Terlambat, atau Selesai.
     */
    public function status(?CarbonInterface $hariIni = null): StatusPeminjaman
    {
        $hariIni = CarbonImmutable::parse($hariIni ?? CarbonImmutable::today())->startOfDay(); // abaikan jam

        $belumKembali = $this->jumlahBelumKembali(); // jumlah koleksi yang belum kembali

        if ($belumKembali === 0) { // semua koleksi sudah kembali
            return StatusPeminjaman::SELESAI;
        }

        if ($hariIni->greaterThan($this->tanggal_harus_kembali)) { // sudah melewati tanggal harus kembali
            return StatusPeminjaman::TERLAMBAT;
        }

        return StatusPeminjaman::DIPINJAM; // masih dalam masa pinjam
    }

    /**
     * Menghitung sisa hari sampai tanggal harus kembali (BAB 7.4).
     *
     * @param  CarbonInterface|null  $hariIni  Tanggal acuan, bawaan hari ini.
     * @return int Sisa hari; 0 berarti jatuh tempo hari ini, negatif berarti sudah lewat.
     */
    public function sisaHari(?CarbonInterface $hariIni = null): int
    {
        $hariIni = CarbonImmutable::parse($hariIni ?? CarbonImmutable::today())->startOfDay(); // abaikan jam

        return (int) $hariIni->diffInDays($this->tanggal_harus_kembali, false); // tanggal harus kembali dikurangi hari ini
    }

    /**
     * Memeriksa apakah peminjaman segera jatuh tempo: masih ada yang belum kembali dan sisanya 0 sampai 2 hari (FR-32).
     *
     * Tanda ini bukan status baru; peminjamannya tetap berstatus Dipinjam.
     *
     * @param  CarbonInterface|null  $hariIni  Tanggal acuan, bawaan hari ini.
     * @return bool True jika segera jatuh tempo.
     */
    public function segeraJatuhTempo(?CarbonInterface $hariIni = null): bool
    {
        if ($this->jumlahBelumKembali() === 0) { // semua sudah kembali: tidak perlu tanda
            return false;
        }

        $sisa = $this->sisaHari($hariIni); // sisa hari sampai harus kembali

        return $sisa >= 0 && $sisa <= self::BATAS_SEGERA; // 2, 1, atau 0 hari lagi
    }

    /**
     * Teks sisa waktu untuk ditampilkan, misalnya "2 hari lagi", "hari ini", atau "lewat 3 hari".
     *
     * @param  CarbonInterface|null  $hariIni  Tanggal acuan, bawaan hari ini.
     * @return string Keterangan sisa waktu.
     */
    public function keteranganSisa(?CarbonInterface $hariIni = null): string
    {
        $sisa = $this->sisaHari($hariIni); // sisa hari sampai harus kembali

        return match (true) { // pilih teks sesuai sisa hari
            $sisa > 0 => $sisa.' hari lagi',
            $sisa === 0 => 'hari ini',
            default => 'lewat '.abs($sisa).' hari',
        };
    }

    /**
     * Memeriksa apakah peminjaman masih boleh diubah atau dibatalkan: belum ada satu pun koleksi yang kembali.
     *
     * @return bool True jika belum ada pengembalian.
     */
    public function bisaDiubah(): bool
    {
        if ($this->relationLoaded('detail')) { // relasi sudah dimuat di halaman rincian
            return $this->detail->every(fn (DetailPeminjaman $detail): bool => $detail->tanggal_kembali === null);
        }

        return ! $this->detail()->whereNotNull('tanggal_kembali')->exists(); // jika belum, periksa dengan query
    }

    /**
     * Menghitung koleksi yang belum kembali tanpa query tambahan bila datanya sudah dimuat.
     *
     * @return int Jumlah koleksi dengan tanggal_kembali kosong.
     */
    private function jumlahBelumKembali(): int
    {
        if ($this->belum_kembali_count !== null) { // hasil withCount di daftar peminjaman
            return (int) $this->belum_kembali_count;
        }

        if ($this->relationLoaded('detail')) { // relasi detail sudah dimuat di halaman rincian
            return $this->detail->whereNull('tanggal_kembali')->count();
        }

        return $this->detail()->whereNull('tanggal_kembali')->count(); // jika belum, hitung dengan query
    }
}
