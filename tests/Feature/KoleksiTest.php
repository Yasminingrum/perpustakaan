<?php

namespace Tests\Feature;

use App\Models\Koleksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * TC-51 sampai TC-61 dan TC-67 sampai TC-71: kelola koleksi serta ekspor dan impor CSV.
 */
class KoleksiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Data form koleksi yang benar.
     *
     * @param  array<string, mixed>  $ubah  Nilai yang menggantikan bawaan.
     * @return array<string, mixed>
     */
    private function dataKoleksi(array $ubah = []): array
    {
        return array_merge([
            'kode' => 'K013',
            'judul' => 'Koleksi Uji Baru',
            'pengarang' => 'Pengarang Uji G',
            'penerbit' => 'Penerbit Uji',
            'tahun' => 2024,
            'jenis_koleksi_id' => 1, // Buku dari seeder
            'stok' => 4,
        ], $ubah);
    }

    private function cari(string $kode): Koleksi
    {
        return Koleksi::query()->where('kode', $kode)->firstOrFail();
    }

    /** TC-51: koleksi baru tampil di katalog. */
    public function test_tc51_tambah_koleksi(): void
    {
        $this->loginPetugas();

        $this->post(route('koleksi.store'), $this->dataKoleksi())->assertRedirect(route('koleksi.index'));

        $this->get('/katalog?cari=Koleksi Uji Baru')->assertSee('K013')->assertSee('4 dari 4');
    }

    /** TC-52 sampai TC-55: kode ganda, judul kosong, dan batas panjang judul. */
    public function test_tc52_tc55_validasi(): void
    {
        $this->loginPetugas();

        $this->post(route('koleksi.store'), $this->dataKoleksi(['kode' => 'K001']))
            ->assertSessionHasErrors(['kode' => 'Kode koleksi sudah digunakan.']);
        $this->post(route('koleksi.store'), $this->dataKoleksi(['judul' => '']))
            ->assertSessionHasErrors(['judul' => 'Judul wajib diisi.']);
        $this->post(route('koleksi.store'), $this->dataKoleksi(['judul' => str_repeat('a', 201)]))
            ->assertSessionHasErrors(['judul' => 'Judul paling banyak 200 karakter.']);

        $this->post(route('koleksi.store'), $this->dataKoleksi(['judul' => str_repeat('a', 200)]))->assertSessionHasNoErrors();
        $this->assertSame(200, mb_strlen($this->cari('K013')->judul));
    }

    /** TC-56: ubah judul. */
    public function test_tc56_ubah_judul(): void
    {
        $this->loginPetugas();
        $koleksi = $this->cari('K012');

        $this->put(route('koleksi.update', $koleksi), $this->dataKoleksi(['kode' => 'K012', 'judul' => 'Statistika Terapan', 'stok' => 1]))
            ->assertSessionHasNoErrors();

        $this->get('/katalog?cari=Statistika')->assertSee('Statistika Terapan');
    }

    /** TC-57 dan TC-58: hapus koleksi yang belum dan sudah pernah dipinjam. */
    public function test_tc57_tc58_hapus(): void
    {
        $this->loginPetugas();

        $this->delete(route('koleksi.destroy', $this->cari('K012')))->assertSessionHas('sukses');
        $this->assertFalse(Koleksi::query()->where('kode', 'K012')->exists());

        $this->delete(route('koleksi.destroy', $this->cari('K001')))
            ->assertSessionHas('galat', 'Koleksi tidak dapat dihapus karena tercatat di peminjaman.');
        $this->assertTrue(Koleksi::query()->where('kode', 'K001')->exists());

        $this->get(route('koleksi.index'))->assertSee('data-konfirmasi', false); // penghapusan meminta konfirmasi
    }

    /** TC-59 sampai TC-61: stok dibandingkan dengan jumlah yang sedang dipinjam. */
    public function test_tc59_tc61_stok(): void
    {
        $this->loginPetugas();
        $k001 = $this->cari('K001');
        $dataK001 = $this->dataKoleksi(['kode' => 'K001', 'judul' => 'Dasar Pemrograman', 'pengarang' => 'Pengarang Uji A']);

        $this->put(route('koleksi.update', $k001), [...$dataK001, 'stok' => 0])->assertSessionHasErrors('stok');
        $this->assertSame(3, $k001->fresh()->stok);

        $this->put(route('koleksi.update', $k001), [...$dataK001, 'stok' => 1])->assertSessionHasNoErrors();
        $this->get('/katalog?cari=Dasar Pemrograman')->assertSee('Habis');

        $k004 = $this->cari('K004');
        $this->put(route('koleksi.update', $k004), $this->dataKoleksi(['kode' => 'K004', 'stok' => -1]))
            ->assertSessionHasErrors(['stok' => 'Stok tidak boleh kurang dari 0.']);
        $this->assertSame(2, $k004->fresh()->stok);
    }

    /** TC-67: ekspor berisi judul kolom dan 12 baris. */
    public function test_tc67_ekspor(): void
    {
        $this->loginPetugas();

        $isi = $this->get(route('koleksi.ekspor'))->assertOk()->streamedContent();
        $baris = array_values(array_filter(explode("\n", $isi)));

        $this->assertCount(13, $baris);
        $this->assertSame('kode,judul,pengarang,penerbit,tahun,jenis,stok', $baris[0]);
    }

    /** TC-68: impor berkas yang seluruhnya benar. */
    public function test_tc68_impor_benar(): void
    {
        $this->loginPetugas();
        $berkas = new UploadedFile($this->berkasUji('impor-benar.csv'), 'impor-benar.csv', 'text/csv', null, true);

        $this->post(route('koleksi.impor'), ['berkas' => $berkas])->assertRedirect(route('koleksi.index'));

        $this->get(route('koleksi.index'))->assertSee('3 baris berhasil diimpor.');
        $this->get('/katalog?cari=Koleksi Impor')->assertSee('K201')->assertSee('K202')->assertSee('K203');
    }

    /** TC-69: impor berkas campuran. */
    public function test_tc69_impor_campuran(): void
    {
        $this->loginPetugas();
        $berkas = new UploadedFile($this->berkasUji('impor-campuran.csv'), 'impor-campuran.csv', 'text/csv', null, true);

        $this->post(route('koleksi.impor'), ['berkas' => $berkas]);

        $this->get(route('koleksi.index'))
            ->assertSee('2 baris berhasil diimpor.')
            ->assertSee('Baris 4: Kode koleksi sudah digunakan.')
            ->assertSee('Baris 5: Judul wajib diisi.')
            ->assertSee('Baris 6: Stok tidak boleh kurang dari 0.')
            ->assertSee('Baris 7: Jenis &quot;Kaset&quot; tidak terdaftar.', false);
    }

    /** TC-70 dan TC-71: judul kolom salah dan berkas bukan CSV. */
    public function test_tc70_tc71_berkas_ditolak(): void
    {
        $this->loginPetugas();
        $jumlahAwal = Koleksi::query()->count();

        $kolomSalah = new UploadedFile($this->berkasUji('impor-kolom-salah.csv'), 'impor-kolom-salah.csv', 'text/csv', null, true);
        $this->post(route('koleksi.impor'), ['berkas' => $kolomSalah])
            ->assertSessionHasErrors(['berkas' => 'Judul kolom salah. Format yang benar: kode,judul,pengarang,penerbit,tahun,jenis,stok.']);

        $pdf = new UploadedFile($this->berkasUji('dokumen.pdf'), 'dokumen.pdf', 'application/pdf', null, true);
        $this->post(route('koleksi.impor'), ['berkas' => $pdf])->assertSessionHasErrors(['berkas' => 'Berkas harus berformat CSV.']);

        $this->assertSame($jumlahAwal, Koleksi::query()->count());
    }
}
