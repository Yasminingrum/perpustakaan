<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-31 dan FR-32: halaman pinjaman saya.
 */
class PinjamanSayaTest extends TestCase
{
    use RefreshDatabase;

    /** Hanya peminjaman milik anggota yang login yang tampil. */
    public function test_hanya_milik_sendiri(): void
    {
        $this->travelTo('2026-01-06');
        $this->loginAnggota();

        $this->get(route('pinjaman-saya.index'))->assertOk()
            ->assertSee('Dasar Pemrograman')
            ->assertSee('Pengantar Basis Data')
            ->assertDontSee('Jurnal Teknologi Uji')
            ->assertSee('Dipinjam')
            ->assertSee('6 hari lagi');
    }

    /** Tanda segera jatuh tempo untuk sisa 0 sampai 2 hari, terlambat setelahnya. */
    public function test_tanda_jatuh_tempo(): void
    {
        $this->loginAnggota();

        $this->travelTo('2026-01-12');
        $this->get(route('pinjaman-saya.index'))->assertSee('Segera jatuh tempo')->assertSee('hari ini');

        $this->travelTo('2026-01-13');
        $this->get(route('pinjaman-saya.index'))->assertSee('Terlambat')->assertSee('lewat 1 hari')->assertDontSee('Segera jatuh tempo');
    }

    /** Peminjaman yang sudah kembali semua ditandai Sudah kembali, tanpa tanda jatuh tempo. */
    public function test_sudah_kembali(): void
    {
        $this->travelTo('2026-01-12');
        DetailPeminjaman::query()->where('peminjaman_id', 1)->update(['tanggal_kembali' => '2026-01-08', 'petugas_pengembalian_id' => 2]);
        $this->loginAnggota();

        $this->get(route('pinjaman-saya.index'))->assertSee('Sudah kembali')->assertDontSee('Segera jatuh tempo');
    }

    /** Anggota tanpa peminjaman melihat pesan kosong. */
    public function test_belum_ada_pinjaman(): void
    {
        $this->loginAnggota('anggota3@perpus.test');
        $this->assertSame(0, Anggota::query()->where('nomor_anggota', 'A003')->firstOrFail()->peminjaman()->count());

        $this->get(route('pinjaman-saya.index'))->assertSee('Belum ada pinjaman.');
    }

    /** Petugas tidak membuka halaman pinjaman saya. */
    public function test_petugas_ditolak(): void
    {
        $this->loginPetugas();

        $this->get(route('pinjaman-saya.index'))->assertForbidden();
    }
}
