<?php

namespace Tests\Feature;

use App\Models\Koleksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC-72 sampai TC-74: perintah terminal php artisan perpustakaan:koleksi.
 */
class KoleksiCommandTest extends TestCase
{
    use RefreshDatabase;

    /** TC-72: satu koleksi tampil di terminal dan tersimpan. */
    public function test_tc72_satu_koleksi(): void
    {
        $this->artisan('perpustakaan:koleksi')
            ->expectsQuestion('Kode', 'K101')
            ->expectsQuestion('Judul', 'Koleksi Terminal')
            ->expectsQuestion('Pengarang', 'Pengarang Terminal')
            ->expectsQuestion('Penerbit (boleh kosong)', '')
            ->expectsQuestion('Tahun terbit (boleh kosong)', '2024')
            ->expectsChoice('Jenis', 'buku', ['buku', 'majalah', 'jurnal', 'referensi'])
            ->expectsQuestion('Stok', '2')
            ->expectsConfirmation('Tambah koleksi lain?', 'no')
            ->expectsOutputToContain('Koleksi Terminal')
            ->expectsOutput('Jumlah: 1 koleksi')
            ->assertSuccessful();

        $this->assertTrue(Koleksi::query()->where('kode', 'K101')->exists());
    }

    /** TC-73 dan TC-74: dua koleksi diurutkan menurut judul; kode yang dipakai diminta ulang. */
    public function test_tc73_tc74_dua_koleksi_terurut(): void
    {
        $this->artisan('perpustakaan:koleksi')
            ->expectsQuestion('Kode', 'K001')
            ->expectsOutput('Kode koleksi sudah digunakan.')
            ->expectsQuestion('Kode', 'K102')
            ->expectsQuestion('Judul', 'Zebra')
            ->expectsQuestion('Pengarang', 'Pengarang Z')
            ->expectsQuestion('Penerbit (boleh kosong)', '')
            ->expectsQuestion('Tahun terbit (boleh kosong)', '')
            ->expectsChoice('Jenis', 'buku', ['buku', 'majalah', 'jurnal', 'referensi'])
            ->expectsQuestion('Stok', '1')
            ->expectsConfirmation('Tambah koleksi lain?', 'yes')
            ->expectsQuestion('Kode', 'K103')
            ->expectsQuestion('Judul', 'Angsa')
            ->expectsQuestion('Pengarang', 'Pengarang A')
            ->expectsQuestion('Penerbit (boleh kosong)', '')
            ->expectsQuestion('Tahun terbit (boleh kosong)', '')
            ->expectsChoice('Jenis', 'majalah', ['buku', 'majalah', 'jurnal', 'referensi'])
            ->expectsQuestion('Stok', '1')
            ->expectsConfirmation('Tambah koleksi lain?', 'no')
            ->expectsTable(['Kode', 'Judul', 'Pengarang', 'Jenis', 'Stok'], [
                ['K103', 'Angsa', 'Pengarang A', 'Majalah', 1],
                ['K102', 'Zebra', 'Pengarang Z', 'Buku', 1],
            ])
            ->expectsOutput('Jumlah: 2 koleksi')
            ->assertSuccessful();
    }
}
