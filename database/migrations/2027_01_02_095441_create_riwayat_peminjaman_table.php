<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel riwayat perubahan dan pembatalan peminjaman.
 *
 * Setiap kali petugas mengubah atau membatalkan peminjaman, isi sebelum dan sesudahnya dicatat
 * beserta petugas, waktu, dan alasannya, sehingga perubahan tanggal tidak dapat menghapus jejak keterlambatan.
 */
return new class extends Migration
{
    /**
     * Membuat tabel riwayat_peminjaman.
     */
    public function up(): void
    {
        Schema::create('riwayat_peminjaman', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('peminjaman_id'); // sengaja tanpa FK: riwayat tetap ada walaupun peminjaman dibatalkan
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete(); // petugas yang mengubah
            $table->enum('aksi', ['ubah', 'batal']); // jenis perubahan
            $table->string('alasan', 255); // alasan wajib diisi
            $table->json('sebelum'); // isi peminjaman sebelum diubah
            $table->json('sesudah')->nullable(); // isi sesudah diubah; kosong untuk pembatalan
            $table->timestamps();

            $table->index(['peminjaman_id', 'created_at']); // riwayat satu peminjaman, urut waktu
            $table->index('created_at'); // daftar seluruh riwayat dari yang terbaru
        });
    }

    /**
     * Menghapus tabel riwayat_peminjaman.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_peminjaman');
    }
};
