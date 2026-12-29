<?php

namespace Tests\Unit;

use App\Models\Koleksi;
use App\Services\KoleksiCsvService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use UnexpectedValueException;

/**
 * UT-06: impor() pada KoleksiCsvService, serta ekspor() untuk pemeriksaan baca-tulis berkas.
 */
class KoleksiCsvServiceTest extends TestCase
{
    use RefreshDatabase;

    /** UT-06: impor-campuran.csv menghasilkan 2 berhasil, gagal di baris 4, 5, 6, dan 7. */
    public function test_ut06_impor_berkas_campuran(): void
    {
        $hasil = app(KoleksiCsvService::class)->impor($this->berkasUji('impor-campuran.csv'));

        $this->assertSame(2, $hasil->berhasil);
        $this->assertSame([4, 5, 6, 7], array_column($hasil->gagal, 'baris'));
        $this->assertStringContainsString('Kode koleksi sudah digunakan', $hasil->gagal[0]['alasan']);
        $this->assertStringContainsString('Judul wajib diisi', $hasil->gagal[1]['alasan']);
        $this->assertStringContainsString('Stok tidak boleh kurang dari 0', $hasil->gagal[2]['alasan']);
        $this->assertSame('Jenis "Kaset" tidak terdaftar.', $hasil->gagal[3]['alasan']);
        $this->assertSame('Buku', Koleksi::query()->where('kode', 'K211')->firstOrFail()->jenis->nama); // "buku" cocok dengan "Buku"
    }

    /** Judul kolom salah menolak seluruh berkas. */
    public function test_judul_kolom_salah_ditolak(): void
    {
        $this->expectException(UnexpectedValueException::class);

        app(KoleksiCsvService::class)->impor($this->berkasUji('impor-kolom-salah.csv'));
    }

    /** Ekspor menulis 1 baris judul kolom dan 12 baris data. */
    public function test_ekspor_menulis_judul_kolom_dan_seluruh_koleksi(): void
    {
        $berkas = fopen('php://memory', 'w+');

        $jumlah = app(KoleksiCsvService::class)->ekspor($berkas);

        rewind($berkas);
        $baris = array_filter(explode("\n", stream_get_contents($berkas)));
        fclose($berkas);

        $this->assertSame(12, $jumlah);
        $this->assertCount(13, $baris);
        $this->assertSame('kode,judul,pengarang,penerbit,tahun,jenis,stok', $baris[0]);
    }
}
