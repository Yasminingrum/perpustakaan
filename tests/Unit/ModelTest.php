<?php

namespace Tests\Unit;

use App\Enums\Peran;
use App\Enums\StatusPeminjaman;
use App\Models\Anggota;
use App\Models\Koleksi;
use App\Models\Peminjaman;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * UT-07, UT-08, UT-09, dan UT-12: perilaku model.
 */
class ModelTest extends TestCase
{
    use RefreshDatabase;

    /** UT-07: label() menghasilkan teks berbeda untuk setiap model (polymorphism). */
    public function test_ut07_label_anggota_dan_koleksi(): void
    {
        $anggota = new Anggota(['nomor_anggota' => 'A001', 'nama' => 'Anggota Uji Satu']);
        $koleksi = new Koleksi(['kode' => 'K001', 'judul' => 'Dasar Pemrograman']);

        $this->assertSame('A001 – Anggota Uji Satu', $anggota->label());
        $this->assertSame('K001 – Dasar Pemrograman', $koleksi->label());
    }

    /** UT-08: password tersimpan sebagai hash, bukan teks aslinya (RNF-03). */
    public function test_ut08_password_disimpan_sebagai_hash(): void
    {
        $user = User::query()->create([
            'nama' => 'Uji Hash',
            'email' => 'hash@perpus.test',
            'password' => 'rahasia123',
            'peran' => Peran::ANGGOTA,
        ]);

        $tersimpan = User::query()->whereKey($user->id)->value('password'); // nilai mentah di basis data

        $this->assertNotSame('rahasia123', $tersimpan);
        $this->assertTrue(Hash::check('rahasia123', $tersimpan));
    }

    /** UT-09: stok 3, satu belum kembali dan satu sudah kembali, tersedia 2. */
    public function test_ut09_tersedia_dihitung_dari_yang_belum_kembali(): void
    {
        $koleksi = Koleksi::factory()->create(['stok' => 3]);

        $belumKembali = Peminjaman::factory()->dipinjamPada('2026-01-05')->create();
        $belumKembali->koleksi()->attach($koleksi->id);

        $sudahKembali = Peminjaman::factory()->dipinjamPada('2026-01-05')->create();
        $sudahKembali->koleksi()->attach($koleksi->id, ['tanggal_kembali' => '2026-01-06']);

        $this->assertSame(2, $koleksi->tersedia()); // hitung dengan query
        $this->assertSame(2, Koleksi::query()->denganJumlahDipinjam()->find($koleksi->id)->tersedia()); // hitung dengan withCount
    }

    /** UT-12: status DIPINJAM, TERLAMBAT, dan SELESAI. */
    public function test_ut12_status_peminjaman(): void
    {
        $hariIni = CarbonImmutable::parse('2026-01-12');
        $koleksi = Koleksi::factory()->create(['stok' => 5]);

        $jatuhTempoHariIni = Peminjaman::factory()->dipinjamPada('2026-01-05')->create(); // harus kembali 12/01
        $jatuhTempoHariIni->koleksi()->attach($koleksi->id);

        $jatuhTempoKemarin = Peminjaman::factory()->dipinjamPada('2026-01-04')->create(); // harus kembali 11/01
        $jatuhTempoKemarin->koleksi()->attach($koleksi->id);

        $selesai = Peminjaman::factory()->dipinjamPada('2026-01-01')->create();
        $selesai->koleksi()->attach($koleksi->id, ['tanggal_kembali' => '2026-01-03']);

        $this->assertSame(StatusPeminjaman::DIPINJAM, $jatuhTempoHariIni->status($hariIni));
        $this->assertSame(StatusPeminjaman::TERLAMBAT, $jatuhTempoKemarin->status($hariIni));
        $this->assertSame(StatusPeminjaman::SELESAI, $selesai->status($hariIni));
    }
}
