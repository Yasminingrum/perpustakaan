<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * TC-19 sampai TC-36, TC-46 sampai TC-48, dan TC-50: pencatatan peminjaman, stok, dan status.
 */
class PeminjamanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Id koleksi dari kodenya.
     */
    private function koleksi(string $kode): int
    {
        return Koleksi::query()->where('kode', $kode)->value('id');
    }

    /**
     * Id anggota dari nomornya.
     */
    private function anggota(string $nomor): int
    {
        return Anggota::query()->where('nomor_anggota', $nomor)->value('id');
    }

    /**
     * Mengirim form peminjaman.
     *
     * @param  list<string>  $kodeKoleksi  Kode koleksi yang dipinjam.
     */
    private function pinjam(string $nomorAnggota, array $kodeKoleksi, ?string $tanggal = null): TestResponse
    {
        return $this->post(route('peminjaman.store'), [
            'anggota_id' => $this->anggota($nomorAnggota),
            'koleksi_ids' => array_map(fn (string $kode): int => $this->koleksi($kode), $kodeKoleksi),
            'tanggal_pinjam' => $tanggal ?? now()->toDateString(),
        ]);
    }

    /** TC-19 dan TC-21: satu koleksi tersimpan, rincian berisi anggota, koleksi, dan petugas. */
    public function test_tc19_tc21_satu_koleksi(): void
    {
        $this->loginPetugas();

        $respons = $this->pinjam('A003', ['K005']);

        $peminjaman = Peminjaman::query()->latest('id')->first();
        $respons->assertRedirect(route('peminjaman.show', $peminjaman));
        $this->get(route('peminjaman.show', $peminjaman))
            ->assertSee('A003 – Anggota Uji Tiga')
            ->assertSee('K005 – Algoritma dan Struktur Data')
            ->assertSee('Dicatat oleh Petugas Uji');
    }

    /** TC-20: tiga koleksi dalam satu peminjaman. */
    public function test_tc20_tiga_koleksi(): void
    {
        $this->loginPetugas();
        $jumlahAwal = Peminjaman::query()->count();

        $this->pinjam('A003', ['K005', 'K006', 'K007'])->assertSessionHasNoErrors();

        $this->assertSame($jumlahAwal + 1, Peminjaman::query()->count());
        $this->assertSame(3, Peminjaman::query()->latest('id')->first()->koleksi()->count());
    }

    /** TC-22 sampai TC-26: tanggal harus kembali dihitung sistem. */
    public function test_tc22_tc26_tanggal_harus_kembali(): void
    {
        $this->loginPetugas();
        $kasus = [
            '2026-01-05' => '2026-01-12',
            '2026-01-28' => '2026-02-04',
            '2025-12-28' => '2026-01-04',
            '2024-02-25' => '2024-03-03',
            '2026-02-25' => '2026-03-04',
        ];

        foreach ($kasus as $pinjam => $harusKembali) {
            $this->pinjam('A003', ['K011'], $pinjam)->assertSessionHasNoErrors();
            $this->assertSame($harusKembali, Peminjaman::query()->latest('id')->first()->tanggal_harus_kembali->toDateString());
        }

        $this->get(route('peminjaman.create'))->assertSee('id="tanggal_harus_kembali"', false)->assertSee('readonly', false);
    }

    /** TC-27 sampai TC-30 dan TC-32: validasi isian peminjaman. */
    public function test_tc27_tc32_validasi(): void
    {
        $this->loginPetugas();
        $jumlahAwal = Peminjaman::query()->count();

        $this->post(route('peminjaman.store'), ['anggota_id' => '', 'koleksi_ids' => [$this->koleksi('K005')], 'tanggal_pinjam' => now()->toDateString()])
            ->assertSessionHasErrors(['anggota_id' => 'Anggota wajib dipilih.']);
        $this->post(route('peminjaman.store'), ['anggota_id' => $this->anggota('A003'), 'koleksi_ids' => [''], 'tanggal_pinjam' => now()->toDateString()])
            ->assertSessionHasErrors(['koleksi_ids' => 'Pilih minimal satu koleksi.']);
        $this->pinjam('A003', ['K005'], '')->assertSessionHasErrors(['tanggal_pinjam' => 'Tanggal pinjam wajib diisi.']);
        $this->pinjam('A003', ['K005'], now()->addDay()->toDateString())
            ->assertSessionHasErrors(['tanggal_pinjam' => 'Tanggal pinjam tidak boleh setelah hari ini.']);
        $this->pinjam('A003', ['K005', 'K005'])
            ->assertSessionHasErrors(['koleksi_ids.0' => 'Koleksi yang sama hanya boleh dipilih satu kali.']);

        $this->assertSame($jumlahAwal, Peminjaman::query()->count());
    }

    /** TC-31: tanggal hari ini diterima. */
    public function test_tc31_tanggal_hari_ini(): void
    {
        $this->loginPetugas();

        $this->pinjam('A003', ['K011'])->assertSessionHasNoErrors()->assertRedirect();
    }

    /** TC-33: stok tersedia berkurang setelah dipinjam. */
    public function test_tc33_stok_berkurang(): void
    {
        $this->loginPetugas();
        $this->get('/katalog?cari=Algoritma')->assertSee('2 dari 2');

        $this->pinjam('A003', ['K005']);

        $this->get('/katalog?cari=Algoritma')->assertSee('1 dari 2');
    }

    /** TC-34 dan TC-35: koleksi habis menolak seluruh peminjaman. */
    public function test_tc34_tc35_stok_habis(): void
    {
        $this->loginPetugas();
        $jumlahAwal = Peminjaman::query()->count();

        $this->pinjam('A003', ['K003'])->assertSessionHasErrors(['koleksi_ids' => 'Stok koleksi habis: Jurnal Teknologi Uji.']);
        $this->pinjam('A003', ['K004', 'K003'])->assertSessionHasErrors(['koleksi_ids' => 'Stok koleksi habis: Jurnal Teknologi Uji.']);

        $this->assertSame($jumlahAwal, Peminjaman::query()->count());
        $this->get('/katalog?cari=Basis Data Lanjut')->assertSee('2 dari 2');
    }

    /** TC-36: eksemplar terakhir hanya dapat dipinjam sekali. */
    public function test_tc36_eksemplar_terakhir(): void
    {
        $this->loginPetugas();

        $this->pinjam('A003', ['K006'])->assertSessionHasNoErrors();
        $this->pinjam('A001', ['K006'])->assertSessionHasErrors('koleksi_ids');
    }

    /** TC-46 dan TC-50: data awal terlambat, urutan terbaru di atas. */
    public function test_tc46_tc50_daftar_dan_status_awal(): void
    {
        $this->loginPetugas();

        $this->get(route('peminjaman.index'))
            ->assertSeeInOrder(['A001 – Anggota Uji Satu', '05/01/2026', 'Terlambat', 'A002 – Anggota Uji Dua', '02/01/2026', 'Terlambat']);
    }

    /** TC-47 dan TC-48: harus kembali hari ini masih Dipinjam, kemarin Terlambat. */
    public function test_tc47_tc48_batas_terlambat(): void
    {
        $this->loginPetugas();

        $this->pinjam('A003', ['K011'], now()->subDays(7)->toDateString());
        $this->get(route('peminjaman.show', Peminjaman::query()->latest('id')->first()))->assertSee('Dipinjam');

        $this->pinjam('A003', ['K011'], now()->subDays(8)->toDateString());
        $this->get(route('peminjaman.show', Peminjaman::query()->latest('id')->first()))->assertSee('Terlambat');
    }
}
