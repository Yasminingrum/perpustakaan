<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Membuat enam tabel perpustakaan dan tabel sessions bawaan Laravel.
 *
 * Berkas ini menggantikan migration users bawaan Laravel. Struktur dan
 * indeksnya sama dengan perpustakaan.sql.
 */
return new class extends Migration
{
    /**
     * Membuat tabel dari tabel induk ke tabel yang merujuknya.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('peran', 20);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('nomor_anggota', 20)->unique();
            $table->string('nama', 100);
            $table->string('alamat')->nullable();
            $table->string('telepon', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('jenis_koleksi', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->timestamps();
        });

        Schema::create('koleksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('judul', 200)->index();
            $table->string('pengarang', 150);
            $table->string('penerbit', 150)->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->unsignedBigInteger('jenis_koleksi_id');
            $table->unsignedSmallInteger('stok')->default(1);
            $table->timestamps();

            // Indeks gabungan: menyaring sekaligus mengurutkan menurut judul
            $table->index(['jenis_koleksi_id', 'judul']);
            $table->index(['tahun', 'judul']);
            $table->foreign('jenis_koleksi_id')->references('id')->on('jenis_koleksi')->restrictOnDelete();
        });

        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('anggota_id');
            $table->unsignedBigInteger('petugas_id');
            $table->date('tanggal_pinjam')->index();
            $table->date('tanggal_harus_kembali');
            $table->timestamps();

            // Untuk halaman Pinjaman Saya, dari yang terbaru
            $table->index(['anggota_id', 'tanggal_pinjam']);
            $table->foreign('anggota_id')->references('id')->on('anggota')->restrictOnDelete();
            $table->foreign('petugas_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('detail_peminjaman', function (Blueprint $table) {
            $table->unsignedBigInteger('peminjaman_id');
            $table->unsignedBigInteger('koleksi_id');
            $table->date('tanggal_kembali')->nullable();
            $table->unsignedBigInteger('petugas_pengembalian_id')->nullable();
            $table->timestamps();

            $table->primary(['peminjaman_id', 'koleksi_id']);
            // Untuk menghitung stok tersedia
            $table->index(['koleksi_id', 'tanggal_kembali']);
            // Untuk mencari yang belum kembali di dashboard petugas
            $table->index('tanggal_kembali');
            $table->foreign('peminjaman_id')->references('id')->on('peminjaman')->restrictOnDelete();
            $table->foreign('koleksi_id')->references('id')->on('koleksi')->restrictOnDelete();
            $table->foreign('petugas_pengembalian_id')->references('id')->on('users')->restrictOnDelete();
        });

        // SQLite, yang biasa dipakai uji unit, tidak mendukung perintah ini
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_peran_check
                CHECK (peran IN ('petugas_utama', 'petugas', 'anggota'))");
            DB::statement('ALTER TABLE peminjaman ADD CONSTRAINT peminjaman_tanggal_check
                CHECK (tanggal_harus_kembali >= tanggal_pinjam)');
            DB::statement('ALTER TABLE detail_peminjaman ADD CONSTRAINT detail_peminjaman_pengembalian_check
                CHECK ((tanggal_kembali IS NULL) = (petugas_pengembalian_id IS NULL))');
        }

        // Tabel bawaan Laravel untuk menyimpan session login
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Menghapus tabel dengan urutan terbalik agar tidak melanggar FK.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('detail_peminjaman');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('koleksi');
        Schema::dropIfExists('jenis_koleksi');
        Schema::dropIfExists('anggota');
        Schema::dropIfExists('users');
    }
};
