<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tabel peminjaman dan detail_peminjaman.
 *
 * Kamus data: BAB 7.3.4 dan 7.3.5 dokumen desain.
 */
return new class extends Migration
{
    /**
     * Membuat tabel peminjaman dan detail_peminjaman.
     */
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id(); // PK BIGINT UNSIGNED
            $table->foreignId('anggota_id')->constrained('anggota')->restrictOnDelete(); // anggota peminjam
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete(); // petugas pencatat
            $table->date('tanggal_pinjam')->index(); // berindeks untuk urutan daftar peminjaman
            $table->date('tanggal_harus_kembali'); // dihitung sistem: tanggal pinjam + 7 hari
            $table->timestamps(); // created_at dan updated_at
        });

        Schema::create('detail_peminjaman', function (Blueprint $table) {
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->restrictOnDelete(); // FK ke peminjaman
            $table->foreignId('koleksi_id')->constrained('koleksi')->restrictOnDelete(); // FK ke koleksi
            $table->date('tanggal_kembali')->nullable(); // kosong selama masih dipinjam
            $table->foreignId('petugas_pengembalian_id')->nullable() // petugas penerima pengembalian
                ->constrained('users')->restrictOnDelete();
            $table->timestamps(); // created_at dan updated_at

            $table->primary(['peminjaman_id', 'koleksi_id']); // PK gabungan: koleksi sama tidak tercatat dua kali
            $table->index(['koleksi_id', 'tanggal_kembali']); // mempercepat perhitungan stok tersedia
        });
    }

    /**
     * Menghapus tabel detail_peminjaman dan peminjaman.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman'); // hapus tabel anak lebih dulu
        Schema::dropIfExists('peminjaman'); // lalu tabel induk
    }
};
