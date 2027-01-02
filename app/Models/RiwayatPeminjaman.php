<?php

namespace App\Models;

use App\Enums\AksiRiwayat;
use Carbon\CarbonImmutable;
use Database\Factories\RiwayatPeminjamanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan satu perubahan atau pembatalan peminjaman oleh petugas.
 *
 * Isi sebelum dan sesudah disimpan sebagai teks yang sudah jadi (misalnya "K001 – Dasar Pemrograman"),
 * sehingga riwayat tetap dapat dibaca walaupun peminjaman, anggota, atau koleksinya sudah berubah.
 *
 * @property int $id
 * @property int $peminjaman_id
 * @property int $petugas_id
 * @property AksiRiwayat $aksi
 * @property string $alasan
 * @property array{anggota: string, tanggal_pinjam: string, tanggal_harus_kembali: string, koleksi: list<string>} $sebelum
 * @property array{anggota: string, tanggal_pinjam: string, tanggal_harus_kembali: string, koleksi: list<string>}|null $sesudah
 * @property CarbonImmutable $created_at
 * @property-read User $petugas
 * @property-read Peminjaman|null $peminjaman
 */
class RiwayatPeminjaman extends Model
{
    /** @use HasFactory<RiwayatPeminjamanFactory> */
    use HasFactory;

    /**
     * Nama tabel riwayat.
     *
     * @var string
     */
    protected $table = 'riwayat_peminjaman';

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'peminjaman_id',
        'petugas_id',
        'aksi',
        'alasan',
        'sebelum',
        'sesudah',
    ];

    /**
     * Konversi tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aksi' => AksiRiwayat::class,
            'sebelum' => 'array', // JSON menjadi array
            'sesudah' => 'array',
        ];
    }

    /**
     * Peminjaman yang dicatat riwayatnya; null jika sudah dibatalkan.
     *
     * @return BelongsTo<Peminjaman, $this>
     */
    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class); // lewat peminjaman_id, tanpa FK
    }

    /**
     * Petugas yang mengubah atau membatalkan.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /**
     * Bagian yang berubah, untuk ditampilkan, misalnya ['Tanggal pinjam' => ['05/01/2026', '04/01/2026']].
     *
     * @return array<string, array{0: string, 1: string}> Nama bagian => [sebelum, sesudah].
     */
    public function perubahan(): array
    {
        if ($this->sesudah === null) { // pembatalan: tidak ada isi sesudah
            return [];
        }

        $bagian = [
            'anggota' => 'Anggota',
            'tanggal_pinjam' => 'Tanggal pinjam',
            'tanggal_harus_kembali' => 'Harus kembali',
            'koleksi' => 'Koleksi',
        ];
        $hasil = [];

        foreach ($bagian as $kunci => $nama) { // bandingkan setiap bagian
            $lama = is_array($this->sebelum[$kunci]) ? implode(', ', $this->sebelum[$kunci]) : $this->sebelum[$kunci];
            $baru = is_array($this->sesudah[$kunci]) ? implode(', ', $this->sesudah[$kunci]) : $this->sesudah[$kunci];

            if ($lama !== $baru) { // hanya yang berbeda
                $hasil[$nama] = [$lama, $baru];
            }
        }

        return $hasil;
    }
}
