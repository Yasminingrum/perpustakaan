<?php

namespace Tests\Unit;

use App\Repositories\Interfaces\PeminjamanRepositoryInterface;
use App\Services\PeminjamanService;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use PHPUnit\Framework\TestCase;

/**
 * UT-01 sampai UT-04: hitungTanggalHarusKembali() tanpa basis data.
 */
class PeminjamanServiceTest extends TestCase
{
    /**
     * Service dengan repository tiruan, karena method yang diuji tidak menyentuh basis data.
     */
    private function service(): PeminjamanService
    {
        return new PeminjamanService($this->createStub(PeminjamanRepositoryInterface::class));
    }

    /** UT-01: teks tanggal di tengah bulan. */
    public function test_ut01_teks_tanggal_ditambah_tujuh_hari(): void
    {
        $hasil = $this->service()->hitungTanggalHarusKembali('2026-01-05');

        $this->assertSame('2026-01-12', $hasil->toDateString());
    }

    /** UT-02: objek tanggal yang melewati akhir tahun. */
    public function test_ut02_objek_tanggal_melewati_akhir_tahun(): void
    {
        $hasil = $this->service()->hitungTanggalHarusKembali(CarbonImmutable::parse('2025-12-28'));

        $this->assertSame('2026-01-04', $hasil->toDateString());
    }

    /** UT-03: lama pinjam lain (padanan overloading dengan parameter opsional). */
    public function test_ut03_lama_pinjam_lain(): void
    {
        $hasil = $this->service()->hitungTanggalHarusKembali('2026-01-05', 14);

        $this->assertSame('2026-01-19', $hasil->toDateString());
    }

    /** UT-04: teks yang bukan tanggal melempar InvalidFormatException. */
    public function test_ut04_teks_salah_melempar_eksepsi(): void
    {
        $this->expectException(InvalidFormatException::class);

        $this->service()->hitungTanggalHarusKembali('bukan tanggal');
    }

    /** TC-23 sampai TC-26 pada tingkat unit: akhir bulan dan Februari kabisat/bukan kabisat. */
    public function test_batas_akhir_bulan_dan_kabisat(): void
    {
        $service = $this->service();

        $this->assertSame('2026-02-04', $service->hitungTanggalHarusKembali('2026-01-28')->toDateString());
        $this->assertSame('2024-03-03', $service->hitungTanggalHarusKembali('2024-02-25')->toDateString());
        $this->assertSame('2026-03-04', $service->hitungTanggalHarusKembali('2026-02-25')->toDateString());
    }
}
