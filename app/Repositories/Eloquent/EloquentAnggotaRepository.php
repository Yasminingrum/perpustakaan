<?php

namespace App\Repositories\Eloquent;

use App\Enums\Peran;
use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\User;
use App\Repositories\Interfaces\AnggotaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi akses data anggota dan akunnya dengan Eloquent dan MySQL.
 */
class EloquentAnggotaRepository implements AnggotaRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function daftar(int $perHalaman): LengthAwarePaginator
    {
        return Anggota::query()
            ->with('user') // muat akun sekaligus untuk menampilkan email
            ->orderBy('nomor_anggota') // urut menurut nomor anggota
            ->paginate($perHalaman);
    }

    /**
     * {@inheritDoc}
     */
    public function cari(string $kata, int $batas): Collection
    {
        $kata = trim($kata); // buang spasi di tepi
        $pola = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kata).'%'; // % dan _ dicari sebagai teks

        return $this->denganStatusPinjam(Anggota::query())
            ->where(function (Builder $syarat) use ($pola): void {
                $syarat->where('nomor_anggota', 'like', $pola) // nomor memuat kata
                    ->orWhere('nama', 'like', $pola); // atau nama memuat kata
            })
            ->orderByRaw('nomor_anggota = ? DESC', [$kata]) // nomor yang sama persis di atas (hasil scan kartu)
            ->orderBy('nama')
            ->orderBy('nomor_anggota')
            ->limit($batas)
            ->get()
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function temukan(int $id): ?Anggota
    {
        return $this->denganStatusPinjam(Anggota::query())->find($id); // null jika tidak ada
    }

    /**
     * {@inheritDoc}
     */
    public function jumlah(): int
    {
        return Anggota::query()->count(); // SELECT COUNT(*)
    }

    /**
     * Menambahkan jumlah peminjaman berjalan dan terlambat ke query anggota.
     *
     * @param  Builder<Anggota>  $query  Query anggota.
     * @return Builder<Anggota> Query dengan dua kolom hitungan.
     */
    private function denganStatusPinjam(Builder $query): Builder
    {
        $belumKembali = fn (Builder $detail) => $detail->whereNull('tanggal_kembali'); // detail yang belum kembali

        return $query->withCount([
            'peminjaman as peminjaman_berjalan_count' => fn (Builder $peminjaman) => $peminjaman
                ->whereHas('detail', $belumKembali), // masih ada koleksi yang belum kembali
            'peminjaman as peminjaman_terlambat_count' => fn (Builder $peminjaman) => $peminjaman
                ->whereHas('detail', $belumKembali)
                ->where('tanggal_harus_kembali', '<', today()->toDateString()), // dan sudah lewat tanggal harus kembali
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function simpan(array $data, ?Anggota $anggota = null): Anggota
    {
        return DB::transaction(function () use ($data, $anggota): Anggota { // akun dan anggota tersimpan bersama
            $user = $anggota !== null ? $anggota->user : new User; // akun lama atau akun baru
            $user->nama = $data['nama']; // nama akun sama dengan nama anggota
            $user->email = $data['email']; // email login
            $user->peran = Peran::ANGGOTA; // akun dari menu anggota selalu berperan anggota

            if (! empty($data['password'])) { // password hanya diganti jika diisi
                $user->password = $data['password']; // otomatis di-hash oleh cast "hashed"
            }

            $user->save(); // INSERT atau UPDATE users

            $anggota ??= new Anggota; // anggota baru jika tidak diberikan
            $anggota->fill([
                'user_id' => $user->id, // hubungkan ke akun
                'nomor_anggota' => $data['nomor_anggota'],
                'nama' => $data['nama'],
                'alamat' => $data['alamat'] ?? null,
                'telepon' => $data['telepon'] ?? null,
            ]);
            $anggota->save(); // INSERT atau UPDATE anggota

            return $anggota->setRelation('user', $user); // kembalikan beserta akunnya
        });
    }

    /**
     * {@inheritDoc}
     */
    public function hapus(Anggota $anggota): void
    {
        DB::transaction(function () use ($anggota): void { // anggota dan akun terhapus bersama
            $user = $anggota->user; // simpan akun sebelum anggota dihapus
            $anggota->delete(); // DELETE anggota lebih dulu karena FK ke users
            $user->delete(); // DELETE akun sehingga tidak dapat login lagi
        });
    }

    /**
     * {@inheritDoc}
     */
    public function pernahMeminjam(Anggota $anggota): bool
    {
        return Peminjaman::query()->where('anggota_id', $anggota->id)->exists(); // SELECT EXISTS
    }
}
