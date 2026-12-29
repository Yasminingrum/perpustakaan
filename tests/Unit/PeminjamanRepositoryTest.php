<?php

namespace Tests\Unit;

use App\Exceptions\StokHabisException;
use App\Exceptions\SudahDikembalikanException;
use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Models\User;
use App\Repositories\Eloquent\EloquentPeminjamanRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UT-05, UT-10, dan UT-11: transaksi penyimpanan dan pengembalian (RNF-08).
 */
class PeminjamanRepositoryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Data peminjaman yang sah untuk dipakai setiap pengujian.
     *
     * @return array{anggota_id: int, petugas_id: int, tanggal_pinjam: string, tanggal_harus_kembali: string}
     */
    private function dataPeminjaman(): array
    {
        return [
            'anggota_id' => Anggota::factory()->create()->id,
            'petugas_id' => User::factory()->petugas()->create()->id,
            'tanggal_pinjam' => '2026-01-05',
            'tanggal_harus_kembali' => '2026-01-12',
        ];
    }

    /** UT-05: salah satu id koleksi tidak ada, tidak ada baris baru. */
    public function test_ut05_id_koleksi_tidak_ada_membatalkan_seluruhnya(): void
    {
        $data = $this->dataPeminjaman();
        $koleksi = Koleksi::factory()->create();
        [$jumlahPinjam, $jumlahDetail] = [Peminjaman::query()->count(), DetailPeminjaman::query()->count()];

        try {
            (new EloquentPeminjamanRepository)->simpan($data, [$koleksi->id, 999999]);
            $this->fail('Eksepsi seharusnya dilempar.');
        } catch (ModelNotFoundException) {
            // eksepsi yang diharapkan
        }

        $this->assertSame($jumlahPinjam, Peminjaman::query()->count()); // tidak ada peminjaman baru
        $this->assertSame($jumlahDetail, DetailPeminjaman::query()->count()); // tidak ada detail baru
    }

    /** UT-10: satu koleksi tersedia dan satu habis, StokHabisException dan tidak ada baris baru. */
    public function test_ut10_stok_habis_membatalkan_seluruhnya(): void
    {
        $data = $this->dataPeminjaman();
        $tersedia = Koleksi::factory()->create(['stok' => 2]);
        $habis = Koleksi::factory()->create(['stok' => 0, 'judul' => 'Koleksi Habis']);
        [$jumlahPinjam, $jumlahDetail] = [Peminjaman::query()->count(), DetailPeminjaman::query()->count()];

        try {
            (new EloquentPeminjamanRepository)->simpan($data, [$tersedia->id, $habis->id]);
            $this->fail('StokHabisException seharusnya dilempar.');
        } catch (StokHabisException $e) {
            $this->assertSame(['Koleksi Habis'], $e->judulHabis); // judul yang habis disebutkan
        }

        $this->assertSame($jumlahPinjam, Peminjaman::query()->count()); // tidak ada peminjaman baru
        $this->assertSame($jumlahDetail, DetailPeminjaman::query()->count()); // tidak ada detail baru
    }

    /** UT-11: koleksi yang sama dikembalikan dua kali, tanggal pertama tetap. */
    public function test_ut11_pengembalian_ganda_ditolak(): void
    {
        $repositori = new EloquentPeminjamanRepository;
        $koleksi = Koleksi::factory()->create(['stok' => 1]);
        $peminjaman = $repositori->simpan($this->dataPeminjaman(), [$koleksi->id]);
        $petugasId = $peminjaman->petugas_id;

        $repositori->kembalikan($peminjaman, [$koleksi->id], '2026-01-06', $petugasId);

        try {
            $repositori->kembalikan($peminjaman, [$koleksi->id], '2026-01-08', $petugasId);
            $this->fail('SudahDikembalikanException seharusnya dilempar.');
        } catch (SudahDikembalikanException) {
            // eksepsi yang diharapkan
        }

        $detail = DetailPeminjaman::query()->where('peminjaman_id', $peminjaman->id)->sole();
        $this->assertSame('2026-01-06', $detail->tanggal_kembali->toDateString());
    }
}
