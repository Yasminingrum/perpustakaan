<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tabel anggota (identitas peminjam).
 *
 * Kamus data: BAB 7.3.2 dokumen desain.
 */
return new class extends Migration
{
    /**
     * Membuat tabel anggota.
     */
    public function up(): void
    {
        Schema::create('anggota', function (Blueprint $table) {
            $table->id(); // PK BIGINT UNSIGNED
            $table->foreignId('user_id')->unique() // satu akun paling banyak satu anggota
                ->constrained('users')->restrictOnDelete(); // FK ke users dengan aturan RESTRICT
            $table->string('nomor_anggota', 20)->unique(); // nomor anggota, unik
            $table->string('nama', 100); // nama anggota, wajib
            $table->string('alamat', 255)->nullable(); // alamat, boleh kosong
            $table->string('telepon', 20)->nullable(); // teks agar angka 0 di depan tidak hilang
            $table->timestamps(); // created_at dan updated_at
        });
    }

    /**
     * Menghapus tabel anggota.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggota'); // hapus tabel anggota
    }
};
