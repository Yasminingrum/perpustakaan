<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-01, FR-27 sampai FR-29: kelola petugas dan akun nonaktif.
 */
class PetugasTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    /** Petugas utama melihat daftar petugas; petugas biasa dan anggota ditolak. */
    public function test_hak_akses_kelola_petugas(): void
    {
        $this->loginPetugasUtama();
        $this->get(route('petugas.index'))->assertOk()
            ->assertSee('utama@perpus.test')->assertSee('petugas2@perpus.test')
            ->assertDontSee('anggota1@perpus.test');

        $this->loginPetugas();
        $this->get(route('petugas.index'))->assertForbidden();
        $this->get(route('peminjaman.index'))->assertOk(); // tetap dapat membuka halaman petugas
        $this->get(route('dashboard'))->assertDontSee(route('petugas.index'));

        $this->loginAnggota();
        $this->get(route('petugas.index'))->assertForbidden();
    }

    /** Petugas utama tetap dapat membuka halaman petugas biasa. */
    public function test_petugas_utama_membuka_halaman_petugas(): void
    {
        $this->loginPetugasUtama();

        $this->get(route('peminjaman.index'))->assertOk();
        $this->get(route('jenis-koleksi.index'))->assertOk();
        $this->get(route('dashboard'))->assertSee(route('petugas.index'));
    }

    /** Akun baru selalu berperan petugas dan dapat login. */
    public function test_tambah_petugas(): void
    {
        $this->loginPetugasUtama();

        $this->post(route('petugas.store'), [
            'nama' => 'Petugas Baru',
            'email' => 'baru@perpus.test',
            'password' => 'rahasia123',
            'peran' => 'petugas_utama', // diabaikan
        ])->assertRedirect(route('petugas.index'));

        $baru = $this->akun('baru@perpus.test');
        $this->assertSame(Peran::PETUGAS, $baru->peran);
        $this->assertTrue($baru->aktif);

        $this->post('/logout');
        $this->post('/login', ['email' => 'baru@perpus.test', 'password' => 'rahasia123'])->assertRedirect(route('dashboard'));
    }

    /** Email ganda dan password pendek ditolak; ubah tanpa password mempertahankan password lama. */
    public function test_validasi_dan_ubah(): void
    {
        $this->loginPetugasUtama();

        $this->post(route('petugas.store'), ['nama' => 'Ganda', 'email' => 'anggota1@perpus.test', 'password' => 'pendek'])
            ->assertSessionHasErrors(['email' => 'Email sudah digunakan.', 'password' => 'Password paling sedikit 8 karakter.']);

        $petugas2 = $this->akun('petugas2@perpus.test');
        $this->put(route('petugas.update', $petugas2), ['nama' => 'Petugas Dua', 'email' => 'petugas2@perpus.test', 'password' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('Petugas Dua', $petugas2->fresh()->nama);

        $this->post('/logout');
        $this->post('/login', ['email' => 'petugas2@perpus.test', 'password' => 'password'])->assertRedirect(route('dashboard'));
    }

    /** Akun anggota tidak dapat dibuka lewat halaman petugas. */
    public function test_akun_anggota_tidak_dikelola(): void
    {
        $this->loginPetugasUtama();

        $this->get(route('petugas.edit', $this->akun('anggota1@perpus.test')))->assertNotFound();
    }

    /** Akun nonaktif ditolak saat login, lalu dapat login lagi setelah diaktifkan (FR-01, FR-28). */
    public function test_nonaktifkan_dan_aktifkan(): void
    {
        $this->loginPetugasUtama();
        $petugas2 = $this->akun('petugas2@perpus.test');

        $this->patch(route('petugas.status', $petugas2))->assertSessionHas('sukses', 'Akun Petugas Uji Dua berhasil dinonaktifkan.');
        $this->assertFalse($petugas2->fresh()->aktif);

        $this->post('/logout');
        $this->from('/login')->post('/login', ['email' => 'petugas2@perpus.test', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Akun ini tidak aktif.']);
        $this->assertGuest();

        $this->loginPetugasUtama();
        $this->patch(route('petugas.status', $petugas2))->assertSessionHas('sukses');
        $this->assertTrue($petugas2->fresh()->aktif);
    }

    /** Akun yang dinonaktifkan saat masih login dikeluarkan pada permintaan berikutnya. */
    public function test_session_akun_nonaktif_diakhiri(): void
    {
        $petugas2 = $this->akun('petugas2@perpus.test');
        $this->actingAs($petugas2);
        $this->get(route('dashboard'))->assertOk();

        $petugas2->forceFill(['aktif' => false])->save(); // dinonaktifkan petugas utama

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun ini tidak aktif.']);
        $this->assertGuest();
    }

    /** Akun sendiri tidak dapat dinonaktifkan atau dihapus, dan tombolnya tidak tampil. */
    public function test_akun_sendiri(): void
    {
        $utama = $this->loginPetugasUtama();

        $this->get(route('petugas.index'))->assertDontSee(route('petugas.status', $utama));
        $this->patch(route('petugas.status', $utama))->assertSessionHas('galat', 'Akun sendiri tidak dapat dinonaktifkan.');
        $this->delete(route('petugas.destroy', $utama))->assertSessionHas('galat', 'Akun sendiri tidak dapat dihapus.');
        $this->assertTrue($utama->fresh()->aktif);
    }

    /** Petugas yang tercatat di transaksi tidak dapat dihapus; yang belum tercatat dapat dihapus (FR-29). */
    public function test_hapus_petugas(): void
    {
        $this->loginPetugasUtama();

        $this->delete(route('petugas.destroy', $this->akun('petugas@perpus.test')))
            ->assertSessionHas('galat', 'Akun tidak dapat dihapus karena tercatat di transaksi. Nonaktifkan akun ini sebagai gantinya.');

        $this->delete(route('petugas.destroy', $this->akun('petugas2@perpus.test')))
            ->assertSessionHas('sukses', 'Akun petugas berhasil dihapus.');
        $this->assertFalse(User::query()->where('email', 'petugas2@perpus.test')->exists());
    }
}
