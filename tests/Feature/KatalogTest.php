<?php

namespace Tests\Feature;

use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC-10 sampai TC-18, TC-78, dan TC-79: katalog dan pencarian.
 */
class KatalogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kode koleksi pada halaman katalog, sesuai urutan tampil.
     *
     * @param  array<string, mixed>  $parameter  Parameter alamat.
     * @return list<string> Daftar kode.
     */
    private function kodeDiKatalog(array $parameter = []): array
    {
        $halaman = $this->get(route('katalog.index', $parameter))->assertOk()->viewData('koleksi');

        return $halaman->getCollection()->pluck('kode')->all();
    }

    /** TC-10: 12 koleksi, halaman 1 berisi 10 dan halaman 2 berisi 2, urut judul tanpa ganda. */
    public function test_tc10_pembagian_halaman(): void
    {
        $this->loginAnggota();

        $this->get('/katalog')->assertSee('Menampilkan 1–10 dari 12 koleksi');
        $halaman1 = $this->kodeDiKatalog();
        $halaman2 = $this->kodeDiKatalog(['page' => 2]);

        $this->assertCount(10, $halaman1);
        $this->assertCount(2, $halaman2);
        $this->assertCount(12, array_unique([...$halaman1, ...$halaman2]));
        $this->assertSame('K005', $halaman1[0]); // "Algoritma dan Struktur Data" paling awal
    }

    /** TC-11: data K001 sama dengan data uji, tersedia 2 dari 3. */
    public function test_tc11_baris_k001(): void
    {
        $this->loginAnggota();

        $this->get('/katalog?cari=Dasar Pemrograman')
            ->assertSeeInOrder(['K001', 'Dasar Pemrograman', 'Pengarang Uji A', 'Penerbit Uji', '2021', 'Buku', '2 dari 3']);
    }

    /** TC-12: koleksi habis tetap tampil dengan tanda Habis. */
    public function test_tc12_koleksi_habis_tetap_tampil(): void
    {
        $this->loginAnggota();

        $this->get('/katalog?cari=Jurnal Teknologi')->assertSee('K003')->assertSee('Habis');
    }

    /** TC-13: katalog kosong. */
    public function test_tc13_belum_ada_koleksi(): void
    {
        DetailPeminjaman::query()->delete();
        Peminjaman::query()->delete();
        Koleksi::query()->delete();
        $this->loginAnggota();

        $this->get('/katalog')->assertOk()->assertSee('Belum ada koleksi.');
    }

    /** TC-14 sampai TC-16: cari judul, pengarang, dan huruf besar. */
    public function test_tc14_tc16_pencarian(): void
    {
        $this->loginAnggota();

        $basis = $this->kodeDiKatalog(['cari' => 'basis']);
        sort($basis);
        $this->assertSame(['K002', 'K004'], $basis);

        $pengarang = $this->kodeDiKatalog(['cari' => 'Pengarang Uji C']);
        sort($pengarang);
        $this->assertSame(['K003', 'K008'], $pengarang);

        $besar = $this->kodeDiKatalog(['cari' => 'BASIS']);
        sort($besar);
        $this->assertSame($basis, $besar);
    }

    /** TC-17 dan TC-18: kata tidak ada, dan kata kunci kosong. */
    public function test_tc17_tc18_tidak_ditemukan_dan_kosong(): void
    {
        $this->loginAnggota();

        $this->get('/katalog?cari=zzzz')->assertSee('Koleksi tidak ditemukan.');
        $this->get('/katalog?cari=')->assertSee('dari 12 koleksi');
    }

    /** TC-78: potongan perintah SQL tidak dijalankan. */
    public function test_tc78_sql_injection(): void
    {
        $this->loginAnggota();

        $this->get('/katalog?cari='.urlencode("' OR '1'='1"))->assertOk()->assertSee('Koleksi tidak ditemukan.');
    }

    /** TC-79: judul berisi HTML tampil sebagai teks biasa. */
    public function test_tc79_html_tidak_dijalankan(): void
    {
        Koleksi::factory()->create(['judul' => '<b>Uji</b>']);
        $this->loginAnggota();

        $this->get('/katalog?cari=Uji</b>')->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false)->assertDontSee('<b>Uji</b>', false);
    }
}
