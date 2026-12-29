<?php

namespace Tests\Unit;

use App\Exceptions\DataMasihDipakaiException;
use App\Models\User;
use App\Services\PetugasService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UT-15: penghapusan dan perubahan status akun petugas (FR-28, FR-29).
 */
class PetugasServiceTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    /** UT-15: petugas yang tercatat di transaksi tidak dapat dihapus. */
    public function test_ut15_hapus_petugas_yang_tercatat_ditolak(): void
    {
        $this->expectException(DataMasihDipakaiException::class);

        app(PetugasService::class)->hapus($this->akun('petugas@perpus.test'), $this->akun('utama@perpus.test'));
    }

    /** Petugas yang belum pernah mencatat transaksi dapat dihapus. */
    public function test_hapus_petugas_tanpa_transaksi(): void
    {
        app(PetugasService::class)->hapus($this->akun('petugas2@perpus.test'), $this->akun('utama@perpus.test'));

        $this->assertFalse(User::query()->where('email', 'petugas2@perpus.test')->exists());
    }

    /** Petugas utama tidak dapat menghapus akunnya sendiri. */
    public function test_hapus_akun_sendiri_ditolak(): void
    {
        $utama = $this->akun('utama@perpus.test');

        $this->expectException(DomainException::class);

        app(PetugasService::class)->hapus($utama, $utama);
    }

    /** Ubah status membalik nilai aktif, kecuali untuk akun sendiri. */
    public function test_ubah_status(): void
    {
        $utama = $this->akun('utama@perpus.test');
        $service = app(PetugasService::class);

        $this->assertFalse($service->ubahStatus($this->akun('petugas2@perpus.test'), $utama)->aktif);
        $this->assertTrue($service->ubahStatus($this->akun('petugas2@perpus.test'), $utama)->aktif);

        $this->expectException(DomainException::class);
        $service->ubahStatus($utama, $utama);
    }
}
