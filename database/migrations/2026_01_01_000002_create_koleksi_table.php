<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tabel koleksi (data yang tampil di katalog).
 *
 * Kamus data: BAB 7.3.3 dokumen desain.
 */
return new class extends Migration
{
    /**
     * Membuat tabel koleksi.
     */
    public function up(): void
    {
        Schema::create('koleksi', function (Blueprint $table) {
            $table->id(); // PK BIGINT UNSIGNED
            $table->string('kode', 20)->unique(); // kode koleksi, unik (mempercepat cari kode)
            $table->string('judul', 200)->index(); // judul, berindeks untuk urutan katalog
            $table->string('pengarang', 150); // pengarang, wajib
            $table->string('penerbit', 150)->nullable(); // penerbit, boleh kosong
            $table->unsignedSmallInteger('tahun')->nullable(); // tahun terbit, boleh kosong
            $table->string('jenis', 20); // buku, majalah, jurnal, atau referensi
            $table->unsignedSmallInteger('stok')->default(1); // jumlah eksemplar yang dimiliki
            $table->timestamps(); // created_at dan updated_at
        });
    }

    /**
     * Menghapus tabel koleksi.
     */
    public function down(): void
    {
        Schema::dropIfExists('koleksi'); // hapus tabel koleksi
    }
};
