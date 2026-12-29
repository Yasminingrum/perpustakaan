<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC-01 sampai TC-09: login, logout, dan hak akses.
 */
class AuthDanHakAksesTest extends TestCase
{
    use RefreshDatabase;

    /** TC-01: login petugas membuka daftar peminjaman. */
    public function test_tc01_login_petugas(): void
    {
        $this->post('/login', ['email' => 'petugas@perpus.test', 'password' => 'password123'])
            ->assertRedirect(route('peminjaman.index'));

        $this->assertAuthenticated();
    }

    /** TC-02: login anggota membuka katalog. */
    public function test_tc02_login_anggota(): void
    {
        $this->post('/login', ['email' => 'anggota1@perpus.test', 'password' => 'password123'])
            ->assertRedirect(route('katalog.index'));
    }

    /** TC-03: password salah menampilkan pesan yang sama. */
    public function test_tc03_password_salah(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'petugas@perpus.test', 'password' => 'salah12345'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    /** TC-04: email dan password kosong. */
    public function test_tc04_isian_kosong(): void
    {
        $this->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.', 'password' => 'Password wajib diisi.']);
    }

    /** TC-05: setelah keluar, katalog tidak dapat dibuka. */
    public function test_tc05_logout(): void
    {
        $this->loginAnggota();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/katalog')->assertRedirect(route('login'));
    }

    /** TC-06: /peminjaman tanpa login diarahkan ke login. */
    public function test_tc06_belum_login(): void
    {
        $this->get('/peminjaman')->assertRedirect(route('login'));
    }

    /** TC-07 dan TC-08: anggota ditolak membuka form peminjaman dan rincian (403). */
    public function test_tc07_tc08_anggota_ditolak_halaman_petugas(): void
    {
        $this->loginAnggota();

        $this->get('/peminjaman/tambah')->assertForbidden()->assertSee('Akses ditolak');
        $this->get('/peminjaman/1')->assertForbidden();
        $this->post('/peminjaman/1/pengembalian', ['koleksi_ids' => [1]])->assertForbidden();
    }

    /** TC-09: menu anggota hanya berisi Katalog, /koleksi dan /anggota ditolak. */
    public function test_tc09_menu_dan_halaman_kelola(): void
    {
        $this->loginAnggota();

        $this->get('/katalog')->assertOk()
            ->assertSee('Katalog')
            ->assertDontSee(route('koleksi.index'))
            ->assertDontSee(route('anggota.index'))
            ->assertDontSee(route('peminjaman.index'));

        $this->get('/koleksi')->assertForbidden();
        $this->get('/anggota')->assertForbidden();
    }

    /** Gelembung akun uji tampil di lingkungan lokal. */
    public function test_gelembung_akun_uji_tampil_di_lokal(): void
    {
        $this->app['env'] = 'local';

        $this->get('/login')->assertOk()
            ->assertSee('Isi cepat akun uji')
            ->assertSee('data-email="petugas@perpus.test"', false)
            ->assertSee('data-email="anggota1@perpus.test"', false);
    }

    /** Gelembung akun uji tidak tampil di produksi agar password tidak terlihat. */
    public function test_gelembung_akun_uji_tersembunyi_di_produksi(): void
    {
        $this->app['env'] = 'production';

        $this->get('/login')->assertOk()
            ->assertDontSee('Isi cepat akun uji')
            ->assertDontSee('password123');
    }

    /** RNF-04: session berakhir setelah 30 menit tidak aktif. */
    public function test_batas_waktu_session_30_menit(): void
    {
        $this->assertSame(30, config('session.lifetime'));
    }
}
