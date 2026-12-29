<?php

namespace Tests\Unit;

use App\Models\Anggota;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UT-14: rekomendasi koleksi untuk anggota (FR-34).
 */
class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private function anggota(string $nomor): Anggota
    {
        return Anggota::query()->where('nomor_anggota', $nomor)->firstOrFail();
    }

    /** UT-14: koleksi populer yang tersedia dan belum pernah dipinjam anggota, urut jumlah pinjam lalu judul. */
    public function test_ut14_rekomendasi_terpopuler(): void
    {
        $kode = app(DashboardService::class)->rekomendasi($this->anggota('A003'))->pluck('kode')->all();

        $this->assertSame(['K001', 'K002'], $kode); // K003 dipinjam juga, tetapi stoknya habis
    }

    /** Koleksi yang lebih sering dipinjam berada di atas. */
    public function test_rekomendasi_urut_jumlah_dipinjam(): void
    {
        $k002 = Koleksi::query()->where('kode', 'K002')->firstOrFail();
        $lain = Peminjaman::factory()->dipinjamPada('2026-01-06')->create();
        $lain->koleksi()->attach($k002->id, ['tanggal_kembali' => '2026-01-07', 'petugas_pengembalian_id' => $lain->petugas_id]);

        $kode = app(DashboardService::class)->rekomendasi($this->anggota('A003'))->pluck('kode')->all();

        $this->assertSame(['K002', 'K001'], $kode); // K002 dipinjam 2 kali
    }

    /** Tanpa koleksi populer yang memenuhi syarat, rekomendasi berisi koleksi terbaru. */
    public function test_rekomendasi_cadangan_koleksi_terbaru(): void
    {
        $kode = app(DashboardService::class)->rekomendasi($this->anggota('A001'))->pluck('kode')->all();

        $this->assertSame(['K012', 'K011', 'K010', 'K009', 'K008'], $kode); // K001, K002 pernah dipinjam A001; K003 habis
    }

    /** Pinjaman berjalan hanya berisi koleksi yang belum kembali. */
    public function test_pinjaman_berjalan(): void
    {
        $pinjaman = app(DashboardService::class)->pinjamanBerjalan($this->anggota('A001'));

        $this->assertSame(['K001', 'K002'], $pinjaman->map(fn ($detail) => $detail->koleksi->kode)->all());
        $this->assertTrue($pinjaman->first()->relationLoaded('peminjaman'));
    }
}
