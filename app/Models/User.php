<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun untuk login. Peran petugas utama, petugas, atau anggota ditentukan oleh enum Peran,
 * dan atribut aktif menentukan apakah akun boleh login.
 *
 * @property int $id
 * @property string $nama
 * @property string $email
 * @property string $password
 * @property Peran $peran
 * @property bool $aktif
 * @property-read Anggota|null $anggota
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Kolom yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'peran',
        'aktif',
    ];

    /**
     * Nilai bawaan atribut, sama dengan nilai bawaan kolom di basis data.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'aktif' => true, // akun baru langsung aktif
    ];

    /**
     * Kolom yang disembunyikan saat model diubah menjadi array atau JSON.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Konversi tipe kolom.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed', // password selalu disimpan sebagai hash (RNF-03)
            'peran' => Peran::class, // teks peran diubah menjadi enum Peran
            'aktif' => 'boolean', // 1/0 di basis data menjadi true/false
        ];
    }

    /**
     * Data anggota milik akun ini. Akun petugas tidak memilikinya.
     *
     * @return HasOne<Anggota, $this>
     */
    public function anggota(): HasOne
    {
        return $this->hasOne(Anggota::class); // relasi 1 : 0..1 lewat anggota.user_id
    }

    /**
     * Memeriksa apakah akun ini milik petugas. Petugas utama juga termasuk petugas.
     *
     * @return bool True jika perannya petugas atau petugas utama.
     */
    public function adalahPetugas(): bool
    {
        return in_array($this->peran, [Peran::PETUGAS, Peran::PETUGAS_UTAMA], true); // petugas utama mewarisi hak petugas
    }

    /**
     * Memeriksa apakah akun ini milik petugas utama.
     *
     * @return bool True jika perannya petugas utama.
     */
    public function adalahPetugasUtama(): bool
    {
        return $this->peran === Peran::PETUGAS_UTAMA; // hanya petugas utama yang mengelola akun petugas
    }
}
