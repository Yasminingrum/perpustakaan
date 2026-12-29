<?php

namespace App\Models;

use Database\Factories\AnggotaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data peminjam. Setiap anggota memiliki satu akun User.
 *
 * @property int $id
 * @property int $user_id
 * @property string $nomor_anggota
 * @property string $nama
 * @property string|null $alamat
 * @property string|null $telepon
 * @property int|null $peminjaman_berjalan_count Peminjaman yang masih ada koleksi belum kembali, diisi oleh withCount().
 * @property int|null $peminjaman_terlambat_count Peminjaman berjalan yang sudah lewat tanggal harus kembali, diisi oleh withCount().
 * @property-read User $user
 */
class Anggota extends ModelPerpustakaan
{
    /** @use HasFactory<AnggotaFactory> */
    use HasFactory;

    /**
     * Nama tabel ditulis langsung karena Laravel membentuk nama jamak bahasa Inggris.
     *
     * @var string
     */
    protected $table = 'anggota';

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nomor_anggota',
        'nama',
        'alamat',
        'telepon',
    ];

    /**
     * Label anggota, misalnya "A001 – Anggota Uji Satu".
     *
     * @return string Nomor dan nama anggota.
     */
    public function label(): string
    {
        return $this->nomor_anggota.' – '.$this->nama; // gabungkan nomor dan nama
    }

    /**
     * Akun login milik anggota.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class); // lewat kolom user_id
    }

    /**
     * Seluruh peminjaman anggota ini.
     *
     * @return HasMany<Peminjaman, $this>
     */
    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class); // relasi 1 : 0..*
    }
}
