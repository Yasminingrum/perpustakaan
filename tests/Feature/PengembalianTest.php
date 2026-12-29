<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\DetailPeminjaman;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * TC-37 sampai TC-45 dan TC-49: pencatatan pengembalian.
 */
class PengembalianTest extends TestCase
{
    use RefreshDatabase;

    private function koleksi(string $kode): int
    {
        return Koleksi::query()->where('kode', $kode)->value('id');
    }

    /** Peminjaman data awal milik anggota tertentu. */
    private function peminjamanAnggota(string $nomor): Peminjaman
    {
        $anggotaId = Anggota::query()->where('nomor_anggota', $nomor)->value('id');

        return Peminjaman::query()->where('anggota_id', $anggotaId)->firstOrFail();
    }

    /**
     * Mengirim form pengembalian.
     *
     * @param  list<string>  $kode  Kode koleksi yang dicentang.
     */
    private function kembalikan(Peminjaman $peminjaman, array $kode, ?string $tanggal = null): TestResponse
    {
        return $this->post(route('pengembalian.store', $peminjaman), [
            'koleksi_ids' => array_map(fn (string $k): int => $this->koleksi($k), $kode),
            'tanggal_kembali' => $tanggal ?? now()->toDateString(),
        ]);
    }

    /** TC-37 sampai TC-39: pengembalian sebagian lalu sisanya. */
    public function test_tc37_tc39_pengembalian_sebagian(): void
    {
        $this->loginPetugas();
        $peminjaman = $this->peminjamanAnggota('A001');

        $this->kembalikan($peminjaman, ['K001'])->assertSessionHasNoErrors()->assertRedirect(route('peminjaman.show', $peminjaman));

        $detail = DetailPeminjaman::query()->where('peminjaman_id', $peminjaman->id)->get()->keyBy('koleksi_id');
        $this->assertSame(now()->toDateString(), $detail[$this->koleksi('K001')]->tanggal_kembali->toDateString());
        $this->assertNull($detail[$this->koleksi('K002')]->tanggal_kembali);

        $this->get('/katalog?cari=Dasar Pemrograman')->assertSee('3 dari 3'); // TC-38
        $this->get(route('peminjaman.show', $peminjaman))->assertSee('Petugas Uji')->assertSee('Belum kembali');

        $this->kembalikan($peminjaman, ['K002'])->assertSessionHasNoErrors(); // TC-39
        $this->get(route('peminjaman.show', $peminjaman))->assertSee('Selesai')->assertSee('Semua koleksi sudah dikembalikan.');
    }

    /** TC-41: kembali di tanggal yang sama dengan tanggal pinjam, lalu dapat dipinjam lagi. */
    public function test_tc41_kembali_di_tanggal_pinjam(): void
    {
        $this->loginPetugas();

        $this->kembalikan($this->peminjamanAnggota('A002'), ['K003'], '2026-01-02')->assertSessionHasNoErrors();

        $this->get('/katalog?cari=Jurnal Teknologi')->assertSee('1 dari 1');
        $this->post(route('peminjaman.store'), [
            'anggota_id' => Anggota::query()->where('nomor_anggota', 'A003')->value('id'),
            'koleksi_ids' => [$this->koleksi('K003')],
            'tanggal_pinjam' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
    }

    /** TC-42 sampai TC-44: validasi pengembalian. */
    public function test_tc42_tc44_validasi(): void
    {
        $this->loginPetugas();
        $peminjaman = $this->peminjamanAnggota('A001');

        $this->post(route('pengembalian.store', $peminjaman), ['tanggal_kembali' => now()->toDateString()])
            ->assertSessionHasErrors(['koleksi_ids' => 'Pilih minimal satu koleksi yang dikembalikan.']);
        $this->kembalikan($peminjaman, ['K001'], '2026-01-04')
            ->assertSessionHasErrors(['tanggal_kembali' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.']);
        $this->kembalikan($peminjaman, ['K001'], now()->addDay()->toDateString())
            ->assertSessionHasErrors(['tanggal_kembali' => 'Tanggal kembali tidak boleh setelah hari ini.']);

        $this->assertSame(0, DetailPeminjaman::query()->where('peminjaman_id', $peminjaman->id)->whereNotNull('tanggal_kembali')->count());
    }

    /** TC-45: pengembalian kedua untuk koleksi yang sama ditolak, tanggal pertama tetap. */
    public function test_tc45_pengembalian_ganda(): void
    {
        $this->loginPetugas();
        $peminjaman = $this->peminjamanAnggota('A001');

        $this->kembalikan($peminjaman, ['K001'], '2026-01-09')->assertSessionHasNoErrors();
        $this->kembalikan($peminjaman, ['K001'])->assertSessionHasErrors('koleksi_ids');

        $tanggal = DetailPeminjaman::query()->where('peminjaman_id', $peminjaman->id)
            ->where('koleksi_id', $this->koleksi('K001'))->value('tanggal_kembali');
        $this->assertSame('2026-01-09', substr((string) $tanggal, 0, 10));
    }

    /** Koleksi di luar peminjaman ini tidak boleh dicentang. */
    public function test_koleksi_lain_ditolak(): void
    {
        $this->loginPetugas();

        $this->kembalikan($this->peminjamanAnggota('A001'), ['K009'])
            ->assertSessionHasErrors(['koleksi_ids.0' => 'Koleksi yang dipilih bukan bagian dari peminjaman ini.']);
    }

    /** TC-49: peminjaman terlambat menjadi Selesai setelah semua kembali. */
    public function test_tc49_terlambat_menjadi_selesai(): void
    {
        $this->loginPetugas();
        $peminjaman = $this->peminjamanAnggota('A002');
        $this->get(route('peminjaman.show', $peminjaman))->assertSee('Terlambat');

        $this->kembalikan($peminjaman, ['K003']);

        $this->get(route('peminjaman.show', $peminjaman))->assertSee('Selesai');
    }
}
