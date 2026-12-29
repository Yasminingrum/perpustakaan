<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pencarian anggota dan koleksi untuk form peminjaman, serta pencarian di daftar peminjaman.
 */
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    /** Anggota dicari menurut nomor atau nama, beserta jumlah peminjaman berjalan dan terlambat. */
    public function test_cari_anggota(): void
    {
        $this->travelTo('2026-01-13');
        $this->loginPetugas();

        $this->getJson(route('pencarian.anggota', ['q' => 'A001']))
            ->assertOk()
            ->assertJsonPath('0.label', 'A001 – Anggota Uji Satu')
            ->assertJsonPath('0.berjalan', 1)
            ->assertJsonPath('0.terlambat', 1);

        $this->getJson(route('pencarian.anggota', ['q' => 'uji tiga']))->assertJsonCount(1)->assertJsonPath('0.berjalan', 0);
        $this->getJson(route('pencarian.anggota', ['q' => 'Anggota']))->assertJsonCount(3);
        $this->getJson(route('pencarian.anggota', ['q' => '']))->assertExactJson([]);
        $this->getJson(route('pencarian.anggota', ['q' => '%']))->assertExactJson([]); // % dicari sebagai teks
    }

    /** Koleksi dicari menurut kode, judul, atau pengarang; kode yang sama persis di atas (scan barcode). */
    public function test_cari_koleksi(): void
    {
        $this->loginPetugas();

        $this->getJson(route('pencarian.koleksi', ['q' => 'K003']))
            ->assertOk()
            ->assertJsonPath('0.kode', 'K003')
            ->assertJsonPath('0.tersedia', 0); // habis

        $this->getJson(route('pencarian.koleksi', ['q' => 'basis data']))->assertJsonCount(2);
        $this->getJson(route('pencarian.koleksi', ['q' => 'Pengarang Uji F']))->assertJsonCount(2);

        $this->getJson(route('pencarian.koleksi', ['q' => 'K01']))
            ->assertJsonCount(3)
            ->assertJsonPath('0.kode', 'K010'); // tidak ada yang sama persis: urut judul (Kamus ...)
    }

    /** Hasil pencarian dibatasi 10. */
    public function test_hasil_dibatasi(): void
    {
        $this->loginPetugas();

        $this->getJson(route('pencarian.koleksi', ['q' => 'K0']))->assertJsonCount(10);
    }

    /** Pencarian hanya untuk petugas. */
    public function test_anggota_ditolak(): void
    {
        $this->loginAnggota();

        $this->getJson(route('pencarian.anggota', ['q' => 'A']))->assertForbidden();
        $this->getJson(route('pencarian.koleksi', ['q' => 'K']))->assertForbidden();
    }

    /** Form yang dikembalikan karena galat menampilkan lagi anggota dan koleksi yang sudah dipilih. */
    public function test_form_mengingat_pilihan(): void
    {
        $this->loginPetugas();

        $this->from(route('peminjaman.create'))
            ->post(route('peminjaman.store'), ['anggota_id' => 3, 'koleksi_ids' => [5, 3], 'tanggal_pinjam' => now()->toDateString()])
            ->assertSessionHasErrors('koleksi_ids'); // K003 habis

        $halaman = $this->get(route('peminjaman.create'))->assertOk();

        $this->assertSame(['K005', 'K003'], array_column($halaman->viewData('koleksiTerpilih'), 'kode'));
        $this->assertSame('A003 – Anggota Uji Tiga', $halaman->viewData('anggotaTerpilih')['label']);
    }

    /** Daftar peminjaman dapat dicari menurut anggota dan disaring menurut status. */
    public function test_cari_dan_filter_daftar_peminjaman(): void
    {
        $this->travelTo('2026-01-10'); // peminjaman 1 masih dipinjam, peminjaman 2 terlambat
        $this->loginPetugas();

        $this->get(route('peminjaman.index', ['cari' => 'A002']))->assertSee('Anggota Uji Dua')->assertDontSee('Anggota Uji Satu');
        $this->get(route('peminjaman.index', ['status' => 'terlambat']))->assertSee('Anggota Uji Dua')->assertDontSee('Anggota Uji Satu');
        $this->get(route('peminjaman.index', ['status' => 'dipinjam']))->assertSee('Anggota Uji Satu')->assertDontSee('Anggota Uji Dua');
        $this->get(route('peminjaman.index', ['status' => 'selesai']))->assertSee('Peminjaman tidak ditemukan.');
        $this->get(route('peminjaman.index', ['status' => 'ngawur']))->assertSee('dari 2 peminjaman');
    }
}
