<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tabel users (akun petugas dan anggota), token reset, dan session.
 *
 * Kamus data: BAB 7.3.1 dokumen desain.
 */
return new class extends Migration
{
    /**
     * Membuat tabel users, password_reset_tokens, dan sessions.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); // PK BIGINT UNSIGNED, bertambah otomatis
            $table->string('nama', 100); // nama pemilik akun, wajib
            $table->string('email', 150)->unique(); // email login, unik (indeks unik)
            $table->string('password'); // hash password, VARCHAR(255)
            $table->string('peran', 10); // petugas atau anggota (enum Peran)
            $table->rememberToken(); // token "ingat saya" bawaan Laravel
            $table->timestamps(); // created_at dan updated_at
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary(); // email sebagai kunci utama
            $table->string('token'); // token reset password
            $table->timestamp('created_at')->nullable(); // waktu token dibuat
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary(); // id session
            $table->foreignId('user_id')->nullable()->index(); // pemilik session
            $table->string('ip_address', 45)->nullable(); // alamat IP
            $table->text('user_agent')->nullable(); // jenis browser
            $table->longText('payload'); // isi session
            $table->integer('last_activity')->index(); // waktu aktivitas terakhir (batas 30 menit)
        });
    }

    /**
     * Menghapus tabel yang dibuat oleh migration ini.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions'); // hapus tabel session
        Schema::dropIfExists('password_reset_tokens'); // hapus tabel token reset
        Schema::dropIfExists('users'); // hapus tabel users
    }
};
