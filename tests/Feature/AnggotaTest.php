<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC-62 sampai TC-66: kelola anggota beserta akunnya.
 */
class AnggotaTest extends TestCase
{
    use RefreshDatabase;

    private function cari(string $nomor): Anggota
    {
        return Anggota::query()->where('nomor_anggota', $nomor)->with('user')->firstOrFail();
    }

    /** TC-62: anggota baru dapat login dan membuka katalog. */
    public function test_tc62_tambah_anggota_dan_login(): void
    {
        $this->loginPetugas();

        $this->post(route('anggota.store'), [
            'nomor_anggota' => 'A004',
            'nama' => 'Anggota Uji Empat',
            'email' => 'anggota4@perpus.test',
            'password' => 'password123',
        ])->assertRedirect(route('anggota.index'));

        $this->post('/logout');
        $this->post('/login', ['email' => 'anggota4@perpus.test', 'password' => 'password123'])
            ->assertRedirect(route('katalog.index'));
        $this->get('/katalog')->assertOk();
    }

    /** TC-63: nomor dan email yang sudah dipakai. */
    public function test_tc63_nomor_dan_email_ganda(): void
    {
        $this->loginPetugas();

        $this->post(route('anggota.store'), [
            'nomor_anggota' => 'A001',
            'nama' => 'Ganda',
            'email' => 'anggota1@perpus.test',
            'password' => 'password123',
        ])->assertSessionHasErrors(['nomor_anggota' => 'Nomor anggota sudah digunakan.', 'email' => 'Email sudah digunakan.']);
    }

    /** TC-64: ubah telepon tanpa mengisi password, password lama tetap dipakai. */
    public function test_tc64_ubah_tanpa_password(): void
    {
        $this->loginPetugas();
        $anggota = $this->cari('A003');

        $this->put(route('anggota.update', $anggota), [
            'nomor_anggota' => 'A003',
            'nama' => 'Anggota Uji Tiga',
            'telepon' => '081234567890',
            'email' => 'anggota3@perpus.test',
            'password' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame('081234567890', $anggota->fresh()->telepon);
        $this->post('/logout');
        $this->post('/login', ['email' => 'anggota3@perpus.test', 'password' => 'password123'])->assertRedirect(route('katalog.index'));
    }

    /** TC-65: hapus anggota yang belum pernah meminjam, akunnya tidak dapat login. */
    public function test_tc65_hapus_anggota(): void
    {
        $this->loginPetugas();

        $this->delete(route('anggota.destroy', $this->cari('A003')))->assertSessionHas('sukses');

        $this->assertFalse(User::query()->where('email', 'anggota3@perpus.test')->exists());
        $this->post('/logout');
        $this->post('/login', ['email' => 'anggota3@perpus.test', 'password' => 'password123'])->assertSessionHasErrors('email');
    }

    /** TC-66: anggota yang memiliki peminjaman tidak dapat dihapus. */
    public function test_tc66_hapus_ditolak(): void
    {
        $this->loginPetugas();

        $this->delete(route('anggota.destroy', $this->cari('A001')))
            ->assertSessionHas('galat', 'Anggota tidak dapat dihapus karena memiliki catatan peminjaman.');
        $this->assertTrue(Anggota::query()->where('nomor_anggota', 'A001')->exists());
    }
}
