<?php

namespace Tests\Feature;

use App\Enums\AksiRiwayat;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ubah dan batalkan peminjaman yang belum memiliki pengembalian, beserta riwayat perubahannya.
 */
class UbahPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private function koleksi(string $kode): int
    {
        return Koleksi::query()->where('kode', $kode)->value('id');
    }

    /**
     * Data form ubah peminjaman 1 (A001, K001 dan K002, 05/01/2026) dengan penggantian nilai tertentu.
     *
     * @param  array<string, mixed>  $ubah  Nilai yang menggantikan bawaan.
     * @return array<string, mixed>
     */
    private function dataUbah(array $ubah = []): array
    {
        return array_merge([
            'anggota_id' => 1,
            'koleksi_ids' => [$this->koleksi('K001'), $this->koleksi('K002')],
            'tanggal_pinjam' => '2026-01-05',
            'alasan' => 'Salah input tanggal pinjam.',
        ], $ubah);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-06'); // sesudah tanggal pinjam data uji
    }

    /** Tanggal pinjam diubah, tanggal harus kembali dihitung ulang, dan perubahan tercatat. */
    public function test_ubah_tanggal_pinjam(): void
    {
        $this->loginPetugas();
        $peminjaman = Peminjaman::query()->findOrFail(1);

        $this->get(route('peminjaman.show', $peminjaman))->assertSee(route('peminjaman.edit', $peminjaman));
        $this->get(route('peminjaman.edit', $peminjaman))->assertOk()->assertSee('value="2026-01-05"', false);

        $this->put(route('peminjaman.update', $peminjaman), $this->dataUbah(['tanggal_pinjam' => '2026-01-04']))
            ->assertRedirect(route('peminjaman.show', $peminjaman))
            ->assertSessionHas('sukses', 'Peminjaman berhasil diubah.');

        $peminjaman->refresh();
        $this->assertSame('2026-01-04', $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame('2026-01-11', $peminjaman->tanggal_harus_kembali->toDateString()); // tetap 7 hari

        $riwayat = RiwayatPeminjaman::query()->sole();
        $this->assertSame(AksiRiwayat::UBAH, $riwayat->aksi);
        $this->assertSame(['Tanggal pinjam' => ['05/01/2026', '04/01/2026'], 'Harus kembali' => ['12/01/2026', '11/01/2026']], $riwayat->perubahan());

        $this->get(route('peminjaman.show', $peminjaman))
            ->assertSee('Riwayat perubahan')
            ->assertSee('Salah input tanggal pinjam.')
            ->assertSee('Petugas Uji');
    }

    /** Koleksi dapat dikeluarkan dan ditambahkan; stok koleksi yang dikeluarkan kembali tersedia. */
    public function test_ubah_koleksi(): void
    {
        $this->loginPetugas();

        $this->put(route('peminjaman.update', 1), $this->dataUbah([
            'koleksi_ids' => [$this->koleksi('K001'), $this->koleksi('K005')],
            'alasan' => 'Salah pilih koleksi.',
        ]))->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            [$this->koleksi('K001'), $this->koleksi('K005')],
            DetailPeminjaman::query()->where('peminjaman_id', 1)->pluck('koleksi_id')->all(),
        );
        $this->assertSame(2, Koleksi::query()->findOrFail($this->koleksi('K002'))->tersedia()); // stok 2, tidak dipinjam lagi
        $this->assertSame(['Koleksi' => [
            'K001 – Dasar Pemrograman, K002 – Pengantar Basis Data',
            'K001 – Dasar Pemrograman, K005 – Algoritma dan Struktur Data',
        ]], RiwayatPeminjaman::query()->sole()->perubahan());
    }

    /** Anggota dapat diganti. */
    public function test_ubah_anggota(): void
    {
        $this->loginPetugas();

        $this->put(route('peminjaman.update', 1), $this->dataUbah(['anggota_id' => 3, 'alasan' => 'Salah pilih anggota.']))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, Peminjaman::query()->findOrFail(1)->anggota_id);
    }

    /** Koleksi tambahan yang habis ditolak dan tidak ada yang berubah. */
    public function test_koleksi_tambahan_habis(): void
    {
        $this->loginPetugas();

        $this->put(route('peminjaman.update', 1), $this->dataUbah([
            'koleksi_ids' => [$this->koleksi('K001'), $this->koleksi('K002'), $this->koleksi('K003')],
            'tanggal_pinjam' => '2026-01-04',
        ]))->assertSessionHasErrors(['koleksi_ids' => 'Stok koleksi habis: Jurnal Teknologi Uji.']);

        $this->assertSame('2026-01-05', Peminjaman::query()->findOrFail(1)->tanggal_pinjam->toDateString());
        $this->assertSame(0, RiwayatPeminjaman::query()->count());
    }

    /** Koleksi yang sudah ada di peminjaman tidak diperiksa ulang stoknya (K003 stok 1, dipinjam peminjaman ini). */
    public function test_koleksi_lama_tidak_dianggap_habis(): void
    {
        $this->loginPetugas();

        $this->put(route('peminjaman.update', 2), [
            'anggota_id' => 2,
            'koleksi_ids' => [$this->koleksi('K003')],
            'tanggal_pinjam' => '2026-01-03',
            'alasan' => 'Salah input tanggal.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-01-10', Peminjaman::query()->findOrFail(2)->tanggal_harus_kembali->toDateString());
    }

    /** Alasan wajib diisi dan tanggal pinjam tidak boleh setelah hari ini. */
    public function test_validasi(): void
    {
        $this->loginPetugas();

        $this->put(route('peminjaman.update', 1), $this->dataUbah(['alasan' => '', 'tanggal_pinjam' => '2026-01-07']))
            ->assertSessionHasErrors([
                'alasan' => 'Alasan perubahan wajib diisi.',
                'tanggal_pinjam' => 'Tanggal pinjam tidak boleh setelah hari ini.',
            ]);
    }

    /** Menyimpan tanpa perubahan tidak mencatat riwayat. */
    public function test_tanpa_perubahan(): void
    {
        $this->loginPetugas();

        $this->put(route('peminjaman.update', 1), $this->dataUbah())->assertSessionHas('sukses', 'Tidak ada perubahan.');

        $this->assertSame(0, RiwayatPeminjaman::query()->count());
    }

    /** Peminjaman yang sudah ada pengembaliannya tidak dapat diubah atau dibatalkan. */
    public function test_terkunci_setelah_pengembalian(): void
    {
        $this->loginPetugas();
        $this->post(route('pengembalian.store', 1), ['koleksi_ids' => [$this->koleksi('K001')], 'tanggal_kembali' => '2026-01-06']);

        $this->get(route('peminjaman.show', 1))->assertDontSee(route('peminjaman.edit', 1))->assertSee('tidak dapat diubah');
        $this->get(route('peminjaman.edit', 1))->assertRedirect(route('peminjaman.show', 1));

        $this->put(route('peminjaman.update', 1), $this->dataUbah(['tanggal_pinjam' => '2026-01-04']))
            ->assertSessionHas('galat', 'Peminjaman tidak dapat diubah karena sudah ada koleksi yang dikembalikan.');
        $this->delete(route('peminjaman.destroy', 1), ['alasan' => 'Tercatat dua kali.'])
            ->assertSessionHas('galat', 'Peminjaman tidak dapat dibatalkan karena sudah ada koleksi yang dikembalikan.');

        $this->assertSame('2026-01-05', Peminjaman::query()->findOrFail(1)->tanggal_pinjam->toDateString());
        $this->assertSame(0, RiwayatPeminjaman::query()->count());
    }

    /** Pembatalan menghapus peminjaman, mengembalikan stok, dan isinya tetap ada di riwayat. */
    public function test_batalkan(): void
    {
        $this->loginPetugas();

        $this->delete(route('peminjaman.destroy', 2), ['alasan' => 'Tercatat dua kali.'])
            ->assertRedirect(route('peminjaman.index'))
            ->assertSessionHas('sukses', 'Peminjaman berhasil dibatalkan.');

        $this->assertNull(Peminjaman::query()->find(2));
        $this->assertSame(0, DetailPeminjaman::query()->where('peminjaman_id', 2)->count());
        $this->assertSame(1, Koleksi::query()->findOrFail($this->koleksi('K003'))->tersedia()); // stok kembali

        $riwayat = RiwayatPeminjaman::query()->sole();
        $this->assertSame(AksiRiwayat::BATAL, $riwayat->aksi);
        $this->assertSame(['K003 – Jurnal Teknologi Uji'], $riwayat->sebelum['koleksi']);

        $this->get(route('peminjaman.riwayat'))->assertOk()
            ->assertSee('Dibatalkan')
            ->assertSee('Tercatat dua kali.')
            ->assertSee('A002 – Anggota Uji Dua');
    }

    /** Riwayat hanya menautkan peminjaman yang masih ada, termasuk pada baris perubahan sebelum pembatalan. */
    public function test_riwayat_tidak_menautkan_peminjaman_yang_dibatalkan(): void
    {
        $this->loginPetugas();
        $tautan = 'href="'.route('peminjaman.show', 1).'"';
        $this->put(route('peminjaman.update', 1), $this->dataUbah(['tanggal_pinjam' => '2026-01-04']))->assertSessionHasNoErrors();

        $this->get(route('peminjaman.riwayat'))->assertOk()->assertSee($tautan, false); // masih ada: ditautkan

        $this->delete(route('peminjaman.destroy', 1), ['alasan' => 'Tercatat dua kali.'])->assertSessionHasNoErrors();

        $this->get(route('peminjaman.riwayat'))->assertOk()
            ->assertSee('Diubah')
            ->assertSee('No. 1')
            ->assertDontSee($tautan, false); // sudah dihapus: hanya nomornya
    }

    /** Alasan pembatalan wajib diisi; galatnya terpisah dari form pengembalian. */
    public function test_batalkan_tanpa_alasan(): void
    {
        $this->loginPetugas();

        $this->delete(route('peminjaman.destroy', 2), ['alasan' => ''])
            ->assertSessionHasErrorsIn('batal', ['alasan' => 'Alasan pembatalan wajib diisi.']);

        $this->assertNotNull(Peminjaman::query()->find(2));
    }

    /** Anggota tidak dapat mengubah, membatalkan, atau melihat riwayat. */
    public function test_anggota_ditolak(): void
    {
        $this->loginAnggota();

        $this->get(route('peminjaman.edit', 1))->assertForbidden();
        $this->put(route('peminjaman.update', 1), $this->dataUbah())->assertForbidden();
        $this->delete(route('peminjaman.destroy', 1), ['alasan' => 'x'])->assertForbidden();
        $this->get(route('peminjaman.riwayat'))->assertForbidden();
    }

    /** Petugas yang pernah mengubah peminjaman tercatat di transaksi, sehingga tidak dapat dihapus. */
    public function test_petugas_pengubah_tidak_dapat_dihapus(): void
    {
        $petugas2 = User::query()->where('email', 'petugas2@perpus.test')->firstOrFail();
        $this->actingAs($petugas2);
        $this->put(route('peminjaman.update', 1), $this->dataUbah(['tanggal_pinjam' => '2026-01-04']))->assertSessionHasNoErrors();

        $this->loginPetugasUtama();
        $this->delete(route('petugas.destroy', $petugas2))
            ->assertSessionHas('galat', 'Akun tidak dapat dihapus karena tercatat di transaksi. Nonaktifkan akun ini sebagai gantinya.');
    }
}
