<?php

namespace Tests\Unit;

use App\Exceptions\DataMasihDipakaiException;
use App\Models\JenisKoleksi;
use App\Services\JenisKoleksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UT-16: penghapusan jenis koleksi (FR-23).
 */
class JenisKoleksiServiceTest extends TestCase
{
    use RefreshDatabase;

    /** UT-16: jenis yang masih dipakai koleksi tidak dapat dihapus. */
    public function test_ut16_hapus_jenis_yang_dipakai_ditolak(): void
    {
        $buku = JenisKoleksi::query()->where('nama', 'Buku')->firstOrFail();

        try {
            app(JenisKoleksiService::class)->hapus($buku);
            $this->fail('Seharusnya melempar DataMasihDipakaiException.');
        } catch (DataMasihDipakaiException $e) {
            $this->assertSame('Jenis koleksi tidak dapat dihapus karena masih dipakai koleksi.', $e->getMessage());
        }

        $this->assertTrue(JenisKoleksi::query()->whereKey($buku->id)->exists());
    }

    /** Jenis yang tidak dipakai dapat dihapus. */
    public function test_hapus_jenis_tidak_dipakai(): void
    {
        $kaset = JenisKoleksi::factory()->create(['nama' => 'Kaset']);

        app(JenisKoleksiService::class)->hapus($kaset);

        $this->assertFalse(JenisKoleksi::query()->whereKey($kaset->id)->exists());
    }

    /** Pencarian nama tidak membedakan huruf besar dan kecil. */
    public function test_cari_nama(): void
    {
        $service = app(JenisKoleksiService::class);

        $this->assertSame('Buku', $service->cariNama(' buku ')?->nama);
        $this->assertNull($service->cariNama('Kaset'));
    }
}
