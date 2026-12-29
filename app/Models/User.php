<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun untuk login. Peran petugas atau anggota ditentukan oleh enum Peran.
 *
 * @property int $id
 * @property string $nama
 * @property string $email
 * @property string $password
 * @property Peran $peran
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
    ];

    /**
     * Kolom yang disembunyikan saat model diubah menjadi array atau JSON.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
     * Memeriksa apakah akun ini milik petugas.
     *
     * @return bool True jika perannya petugas.
     */
    public function adalahPetugas(): bool
    {
        return $this->peran === Peran::PETUGAS; // bandingkan dengan enum petugas
    }
}
