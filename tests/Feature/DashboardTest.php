<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-30, FR-33, dan FR-34: dashboard petugas dan dashboard anggota.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /** Alamat awal dan /login yang dibuka setelah login diarahkan ke dashboard. */
    public function test_alamat_awal_ke_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->loginAnggota();
        $this->get('/')->assertRedirect(route('dashboard'));
        $this->get('/login')->assertRedirect(route('dashboard'));
    }

    /** Dashboard petugas: 12 koleksi, 3 eksemplar dipinjam, 2 peminjaman terlambat (data uji). */
    public function test_dashboard_petugas(): void
    {
        $this->travelTo('2026-01-13'); // kedua peminjaman data uji sudah terlambat
        $this->loginPetugas();

        $halaman = $this->get(route('dashboard'))->assertOk()
            ->assertViewIs('dashboard.petugas')
            ->assertViewHas('jumlah_koleksi', 12)
            ->assertViewHas('eksemplar_dipinjam', 3)
            ->assertViewHas('peminjaman_terlambat', 2)
            ->assertSeeInOrder(['Anggota Uji Dua', 'Jurnal Teknologi Uji', 'Anggota Uji Satu', 'Dasar Pemrograman']); // paling lama terlambat di atas

        $this->assertCount(2, $halaman->viewData('daftar_terlambat'));
    }

    /** Laporan petugas: jumlah anggota, eksemplar, dan koleksi paling sering dipinjam. */
    public function test_laporan_petugas(): void
    {
        $this->travelTo('2026-01-13');
        $this->loginPetugas();

        $halaman = $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('jumlah_anggota', 3)
            ->assertViewHas('total_eksemplar', 27) // jumlah stok K001 sampai K012
            ->assertViewHas('peminjaman_periode', 2)
            ->assertViewHas('eksemplar_periode', 3)
            ->assertSee('Cetak');

        $this->assertSame(['K001', 'K003', 'K002'], $halaman->viewData('terpopuler')->pluck('kode')->all()); // sama-sama 1 kali: urut judul
    }

    /** Periode laporan membatasi jumlah peminjaman dan koleksi terpopuler, bukan keadaan saat ini. */
    public function test_periode_laporan(): void
    {
        $this->travelTo('2026-02-10'); // peminjaman data uji terjadi bulan Januari
        $this->loginPetugas();

        $this->get(route('dashboard', ['periode' => 'bulan']))
            ->assertViewHas('peminjaman_periode', 0)
            ->assertViewHas('eksemplar_dipinjam', 3) // keadaan saat ini tetap
            ->assertSee('Belum ada peminjaman pada periode ini.');

        $this->get(route('dashboard', ['periode' => 'tahun']))->assertViewHas('peminjaman_periode', 2);
        $this->get(route('dashboard', ['periode' => 'ngawur']))->assertViewHas('periode', 'semua'); // nilai tidak dikenal
    }

    /** Sebelum jatuh tempo tidak ada peminjaman terlambat. */
    public function test_dashboard_petugas_tanpa_terlambat(): void
    {
        $this->travelTo('2026-01-05');
        $this->loginPetugas();

        $this->get(route('dashboard'))
            ->assertViewHas('peminjaman_terlambat', 0)
            ->assertSee('Tidak ada peminjaman yang terlambat.');
    }

    /** Dashboard anggota: koleksi yang sedang dipinjam beserta tandanya, dan rekomendasi. */
    public function test_dashboard_anggota(): void
    {
        $this->travelTo('2026-01-10'); // harus kembali 12/01: sisa 2 hari
        $this->loginAnggota();

        $halaman = $this->get(route('dashboard'))->assertOk()
            ->assertViewIs('dashboard.anggota')
            ->assertSee('Dasar Pemrograman')->assertSee('Pengantar Basis Data')
            ->assertSee('Segera jatuh tempo')->assertSee('2 hari lagi')
            ->assertDontSee('Jurnal Teknologi Uji'); // milik anggota lain

        $this->assertCount(2, $halaman->viewData('pinjaman'));
        $this->assertCount(5, $halaman->viewData('rekomendasi'));
    }

    /** Anggota tanpa pinjaman berjalan melihat pesan kosong. */
    public function test_dashboard_anggota_tanpa_pinjaman(): void
    {
        $this->loginAnggota('anggota3@perpus.test');

        $this->get(route('dashboard'))->assertSee('Tidak ada koleksi yang sedang dipinjam.');
    }

    /** Menu sesuai peran. */
    public function test_menu_sesuai_peran(): void
    {
        $this->loginAnggota();
        $this->get(route('dashboard'))
            ->assertSee(route('pinjaman-saya.index'))
            ->assertDontSee(route('koleksi.index'))
            ->assertDontSee(route('jenis-koleksi.index'));

        $this->loginPetugas();
        $this->get(route('dashboard'))
            ->assertSee(route('jenis-koleksi.index'))
            ->assertDontSee(route('pinjaman-saya.index'));
    }
}
