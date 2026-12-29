<?php

namespace Tests\Feature;

use App\Models\JenisKoleksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-21 sampai FR-23: kelola jenis koleksi.
 */
class JenisKoleksiTest extends TestCase
{
    use RefreshDatabase;

    /** Daftar jenis menampilkan jumlah koleksi; Hapus hanya untuk jenis yang tidak dipakai. */
    public function test_daftar_jenis(): void
    {
        $this->loginPetugas();
        JenisKoleksi::factory()->create(['nama' => 'Kaset']);

        $daftar = $this->get(route('jenis-koleksi.index'))->assertOk()
            ->assertSee('Buku')->assertSee('Kaset')
            ->viewData('jenisKoleksi');

        $this->assertSame(9, $daftar->firstWhere('nama', 'Buku')->koleksi_count);
        $this->assertSame(0, $daftar->firstWhere('nama', 'Kaset')->koleksi_count);
    }

    /** Tambah jenis baru, lalu jenis itu menjadi pilihan di form koleksi. */
    public function test_tambah_jenis(): void
    {
        $this->loginPetugas();

        $this->post(route('jenis-koleksi.store'), ['nama' => '  Kaset  '])
            ->assertRedirect(route('jenis-koleksi.index'))
            ->assertSessionHas('sukses', 'Jenis Kaset berhasil ditambahkan.');

        $this->assertTrue(JenisKoleksi::query()->where('nama', 'Kaset')->exists()); // spasi tepi dibuang
        $this->get(route('koleksi.create'))->assertSee('Kaset');
    }

    /** Nama kosong dan nama yang sudah ada (tanpa membedakan huruf besar) ditolak. */
    public function test_validasi_nama(): void
    {
        $this->loginPetugas();

        $this->post(route('jenis-koleksi.store'), ['nama' => ''])
            ->assertSessionHasErrors(['nama' => 'Nama jenis wajib diisi.']);
        $this->post(route('jenis-koleksi.store'), ['nama' => 'buku'])
            ->assertSessionHasErrors(['nama' => 'Jenis koleksi sudah ada.']);
        $this->post(route('jenis-koleksi.store'), ['nama' => str_repeat('a', 51)])
            ->assertSessionHasErrors(['nama' => 'Nama jenis paling banyak 50 karakter.']);

        $this->assertSame(4, JenisKoleksi::query()->count());
    }

    /** Ubah nama jenis; nama milik sendiri boleh, nama jenis lain ditolak di form ubah. */
    public function test_ubah_jenis(): void
    {
        $this->loginPetugas();
        $majalah = JenisKoleksi::query()->where('nama', 'Majalah')->firstOrFail();

        $this->put(route('jenis-koleksi.update', $majalah), ['nama' => 'Majalah'])->assertSessionHasNoErrors();
        $this->put(route('jenis-koleksi.update', $majalah), ['nama' => 'Majalah Ilmiah'])->assertSessionHasNoErrors();
        $this->assertSame('Majalah Ilmiah', $majalah->fresh()->nama);

        $this->put(route('jenis-koleksi.update', $majalah), ['nama' => 'Jurnal'])
            ->assertSessionHasErrorsIn('ubahJenis', ['nama' => 'Jenis koleksi sudah ada.']);

        $this->get('/katalog?cari=Majalah Sains')->assertSee('Majalah Ilmiah'); // koleksi ikut memakai nama baru
    }

    /** Jenis yang dipakai koleksi tidak dapat dihapus; jenis yang tidak dipakai dapat dihapus. */
    public function test_hapus_jenis(): void
    {
        $this->loginPetugas();
        $buku = JenisKoleksi::query()->where('nama', 'Buku')->firstOrFail();
        $kaset = JenisKoleksi::factory()->create(['nama' => 'Kaset']);

        $this->delete(route('jenis-koleksi.destroy', $buku))
            ->assertSessionHas('galat', 'Jenis koleksi tidak dapat dihapus karena masih dipakai koleksi.');
        $this->assertTrue(JenisKoleksi::query()->whereKey($buku->id)->exists());

        $this->delete(route('jenis-koleksi.destroy', $kaset))->assertSessionHas('sukses');
        $this->assertFalse(JenisKoleksi::query()->whereKey($kaset->id)->exists());
    }

    /** Koleksi dengan jenis yang tidak terdaftar ditolak. */
    public function test_koleksi_dengan_jenis_tidak_terdaftar(): void
    {
        $this->loginPetugas();

        $this->post(route('koleksi.store'), [
            'kode' => 'K013', 'judul' => 'Uji', 'pengarang' => 'Uji', 'jenis_koleksi_id' => 999, 'stok' => 1,
        ])->assertSessionHasErrors(['jenis_koleksi_id' => 'Jenis koleksi tidak terdaftar.']);
    }

    /** Anggota tidak dapat membuka halaman jenis koleksi. */
    public function test_anggota_ditolak(): void
    {
        $this->loginAnggota();

        $this->get(route('jenis-koleksi.index'))->assertForbidden();
        $this->post(route('jenis-koleksi.store'), ['nama' => 'Kaset'])->assertForbidden();
    }
}
