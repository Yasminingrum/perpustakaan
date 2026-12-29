<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Satu koleksi di dalam sebuah peminjaman, beserta tanggal kembali dan petugas penerimanya.
 *
 * @property int $peminjaman_id
 * @property int $koleksi_id
 * @property CarbonImmutable|null $tanggal_kembali
 * @property int|null $petugas_pengembalian_id
 * @property-read Koleksi $koleksi
 * @property-read User|null $petugasPengembalian
 */
class DetailPeminjaman extends Pivot
{
    /**
     * Nama tabel detail peminjaman.
     *
     * @var string
     */
    protected $table = 'detail_peminjaman';

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'peminjaman_id',
        'koleksi_id',
        'tanggal_kembali',
        'petugas_pengembalian_id',
    ];

    /**
     * Konversi tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kembali' => 'immutable_date', // kosong selama masih dipinjam
        ];
    }

    /**
     * Memeriksa apakah koleksi ini sudah dikembalikan.
     *
     * @return bool True jika tanggal kembali sudah terisi.
     */
    public function sudahKembali(): bool
    {
        return $this->tanggal_kembali !== null; // terisi berarti sudah kembali
    }

    /**
     * Koleksi yang dipinjam.
     *
     * @return BelongsTo<Koleksi, $this>
     */
    public function koleksi(): BelongsTo
    {
        return $this->belongsTo(Koleksi::class); // lewat koleksi_id
    }

    /**
     * Peminjaman induk.
     *
     * @return BelongsTo<Peminjaman, $this>
     */
    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class); // lewat peminjaman_id
    }

    /**
     * Petugas yang menerima pengembalian.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugasPengembalian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_pengembalian_id'); // kosong selama masih dipinjam
    }
}
