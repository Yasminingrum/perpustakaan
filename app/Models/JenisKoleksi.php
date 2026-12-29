<?php

namespace App\Models;

use Database\Factories\JenisKoleksiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis koleksi, misalnya Buku atau CD.
 *
 * Disimpan sebagai data, bukan enum, agar petugas dapat menambah jenis baru tanpa mengubah program (BAB 6.2).
 *
 * @property int $id
 * @property string $nama
 * @property int|null $koleksi_count Jumlah koleksi berjenis ini, diisi oleh withCount().
 */
class JenisKoleksi extends ModelPerpustakaan
{
    /** @use HasFactory<JenisKoleksiFactory> */
    use HasFactory;

    /**
     * Nama tabel jenis koleksi.
     *
     * @var string
     */
    protected $table = 'jenis_koleksi';

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
    ];

    /**
     * Label jenis, yaitu namanya, misalnya "Buku".
     *
     * @return string Nama jenis.
     */
    public function label(): string
    {
        return $this->nama; // nama jenis sudah cukup sebagai label
    }

    /**
     * Koleksi yang memakai jenis ini.
     *
     * @return HasMany<Koleksi, $this>
     */
    public function koleksi(): HasMany
    {
        return $this->hasMany(Koleksi::class); // relasi 1 : 0..* lewat koleksi.jenis_koleksi_id
    }
}
