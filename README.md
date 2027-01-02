# Aplikasi Perpustakaan

Aplikasi web untuk mengelola perpustakaan: katalog koleksi, pencatatan peminjaman dan pengembalian, data anggota, serta laporan. Aplikasi dipakai oleh tiga peran (petugas utama, petugas, dan anggota) dan tampilannya menyesuaikan layar laptop maupun HP.

## Fitur

### Semua pengguna
- **Login dan logout** dengan email dan password. Akun yang dinonaktifkan tidak dapat login, dan session-nya langsung berakhir jika akun dinonaktifkan saat masih login.
- **Katalog koleksi**: 10 koleksi per halaman, urut menurut judul, menampilkan stok tersedia atau tanda *Habis*.
  - Pencarian menurut judul atau pengarang.
  - Filter jenis, tahun terbit, dan ketersediaan (tersedia/habis). Filter dapat digabung dengan kata kunci dan tetap terbawa saat pindah halaman.

### Anggota
- **Dashboard**: koleksi yang sedang dipinjam beserta tandanya, dan rekomendasi koleksi. Rekomendasi diambil dari koleksi yang paling sering dipinjam, masih tersedia, dan belum pernah dipinjam anggota itu. Jika tidak ada yang memenuhi syarat, rekomendasi berisi koleksi terbaru.
- **Pinjaman saya**: riwayat peminjaman dengan tanda *Dipinjam*, *Segera jatuh tempo* (sisa 0–2 hari), *Terlambat*, atau *Sudah kembali*.

### Petugas
- **Laporan (dashboard)**: jumlah anggota, judul koleksi, total eksemplar, eksemplar yang sedang dipinjam, dan peminjaman terlambat. Untuk periode bulan ini, tahun ini, atau semua waktu, laporan juga berisi jumlah transaksi, jumlah eksemplar yang dipinjam, dan 10 koleksi yang paling sering dipinjam. Laporan dapat dicetak.
- **Peminjaman**:
  - Satu peminjaman dapat berisi beberapa koleksi. Tanggal harus kembali dihitung otomatis, 7 hari setelah tanggal pinjam.
  - Anggota dan koleksi dicari sambil mengetik (nomor/nama, kode/judul/pengarang). Kode yang sama persis dengan ketikan selalu muncul paling atas, sehingga pencarian juga bisa dilakukan dengan scan barcode lalu Enter.
  - Stok diperiksa di dalam transaksi dengan penguncian baris: jika ada satu koleksi yang habis, seluruh peminjaman ditolak.
  - Daftar peminjaman dapat dicari menurut anggota dan disaring menurut status.
  - Peminjaman dapat **diubah** (anggota, koleksi, tanggal pinjam) atau **dibatalkan** jika salah catat, selama belum ada koleksi yang dikembalikan. Alasan wajib diisi.
  - Setiap perubahan dan pembatalan dicatat di **riwayat**: petugas, waktu, alasan, serta isi sebelum dan sesudahnya. Dengan begitu, menggeser tanggal tidak dapat menghapus jejak keterlambatan.
- **Pengembalian**: sebagian atau seluruh koleksi dari satu peminjaman. Koleksi yang sudah kembali tidak dapat dikembalikan dua kali.
- **Koleksi**:
  - Tambah, ubah, dan hapus koleksi. Stok tidak boleh lebih kecil dari jumlah yang sedang dipinjam, dan koleksi yang pernah dipinjam tidak dapat dihapus.
  - Ekspor dan impor CSV. Impor melaporkan nomor baris yang gagal beserta alasannya.
- **Jenis koleksi**: tambah, ubah, dan hapus. Nama jenis unik tanpa membedakan huruf besar-kecil, dan jenis yang masih dipakai koleksi tidak dapat dihapus.
- **Anggota**: tambah, ubah, dan hapus anggota beserta akun login-nya. Anggota yang punya catatan peminjaman tidak dapat dihapus.

### Petugas utama
- Semua fitur petugas.
- **Kelola petugas**: tambah, ubah, aktifkan/nonaktifkan, dan hapus akun petugas.
  - Akun sendiri tidak dapat dinonaktifkan atau dihapus.
  - Petugas yang sudah tercatat di transaksi (mencatat, menerima pengembalian, atau mengubah peminjaman) tidak dapat dihapus, hanya dinonaktifkan.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Bahasa | PHP 8.3 atau lebih baru |
| Framework | Laravel 13 |
| Basis data | MySQL 8 |
| Tampilan | Blade, CSS biasa, dan JavaScript tanpa framework (tanpa proses build) |
| Pengujian | PHPUnit |
| Kualitas kode | Laravel Pint (format), Larastan level 6 (analisis statis) |

## Arsitektur

Aplikasi memakai lapisan **Controller → Service → Repository**:

- **Controller** (`app/Http/Controllers`) menerima permintaan, memanggil service, dan memilih tampilan.
- **Form Request** (`app/Http/Requests`) memvalidasi isian dengan pesan berbahasa Indonesia.
- **Service** (`app/Services`) berisi aturan bisnis, misalnya perhitungan tanggal harus kembali, pemeriksaan stok, larangan hapus, dan rekomendasi.
- **Repository** (`app/Repositories`) adalah satu-satunya lapisan yang mengakses basis data. Service hanya mengenal interface-nya, dan pasangan interface–implementasi didaftarkan di `AppServiceProvider`.
- **Middleware**: `peran` membatasi halaman menurut peran, dan `akun.aktif` mengeluarkan akun yang dinonaktifkan.

Stok tersedia tidak disimpan sebagai kolom. Nilainya dihitung dari `stok` dikurangi jumlah detail peminjaman yang belum kembali, sehingga selalu konsisten.

### Tabel basis data

| Tabel | Isi |
|---|---|
| `users` | Akun login: nama, email, password (hash), peran, status aktif |
| `anggota` | Data anggota, terhubung ke satu akun |
| `jenis_koleksi` | Daftar jenis koleksi |
| `koleksi` | Kode, judul, pengarang, penerbit, tahun, jenis, stok |
| `peminjaman` | Anggota, petugas pencatat, tanggal pinjam, tanggal harus kembali |
| `detail_peminjaman` | Koleksi per peminjaman, tanggal kembali, petugas pengembalian |
| `riwayat_peminjaman` | Catatan perubahan dan pembatalan peminjaman: petugas, aksi, alasan, isi sebelum dan sesudah (JSON) |
| `sessions` | Session login |

Aturan penting juga dijaga di basis data: kunci asing, indeks unik, dan CHECK constraint (misalnya tanggal harus kembali tidak sebelum tanggal pinjam).

## Instalasi

Prasyarat: PHP 8.3+, Composer, dan MySQL 8.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Buat basis data dan isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`. Setelah itu buat tabel dan data awal:

```bash
php artisan migrate --seed
php artisan serve
```

Aplikasi berjalan di `http://localhost:8000`.

### Akun data uji

Seeder membuat akun berikut. Semuanya memakai password `password`.

| Email | Peran |
|---|---|
| `utama@perpus.test` | Petugas utama |
| `petugas@perpus.test` | Petugas |
| `petugas2@perpus.test` | Petugas |
| `anggota1@perpus.test` … `anggota3@perpus.test` | Anggota |

Seeder juga mengisi 4 jenis koleksi, 12 koleksi, dan 2 peminjaman contoh. Saat `APP_ENV=local`, halaman login menampilkan tombol isi cepat untuk akun-akun di atas. Tombol ini tidak tampil di lingkungan lain.

Ganti password akun-akun ini sebelum aplikasi dipakai sungguhan.

## Perintah tambahan

```bash
# Memasukkan koleksi dari terminal, satu atau beberapa sekaligus
php artisan perpustakaan:koleksi

# Mengisi 1.000 koleksi buatan untuk uji kinerja
php artisan db:seed --class=KoleksiKinerjaSeeder
```

## Format CSV koleksi

Baris pertama berisi judul kolom dengan urutan berikut:

```
kode,judul,pengarang,penerbit,tahun,jenis,stok
```

- `jenis` diisi nama jenis yang sudah terdaftar, misalnya `Buku`, tanpa membedakan huruf besar-kecil.
- `penerbit` dan `tahun` boleh kosong.
- Pemisah `;` (format Excel Indonesia) juga dikenali.
- Ukuran berkas paling besar 2 MB.

## Pengujian

Pengujian memakai basis data MySQL terpisah, `perpustakaan_test` (lihat `phpunit.xml`). Buat basis data itu lebih dulu, lalu jalankan:

```bash
php artisan test --compact     # seluruh pengujian
vendor/bin/pint                # merapikan format kode
vendor/bin/phpstan analyse     # analisis statis
```

## Keamanan

- Password disimpan sebagai hash bcrypt.
- Login dibatasi 10 percobaan per menit.
- Session berakhir setelah 30 menit tidak aktif.
- Semua form memakai token CSRF.
- Query memakai parameter binding, dan karakter `%` dan `_` pada pencarian dicari sebagai teks biasa.
- Semua keluaran di-escape oleh Blade.
- Hak akses diperiksa di server untuk setiap halaman, tidak hanya disembunyikan dari menu.
