<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JenisKoleksiController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KoleksiController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PencarianController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PinjamanSayaController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Rancangan route: BAB 5.2.3 dokumen desain.
| Umum: login. Login: dashboard, katalog, dan logout. Anggota: pinjaman saya.
| Petugas: peminjaman, pengembalian, koleksi, jenis koleksi, anggota, CSV. Petugas utama: kelola petugas.
*/

Route::get('/', function (Request $request): RedirectResponse { // alamat awal diarahkan sesuai status login
    $user = $request->user(); // null jika belum login

    if ($user === null) {
        return redirect()->route('login'); // belum login: ke halaman login
    }

    return redirect()->route('dashboard'); // sudah login: dashboard sesuai peran
});

Route::middleware('guest')->group(function (): void { // hanya untuk yang belum login
    Route::get('/login', [AuthController::class, 'create'])->name('login'); // form login
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1'); // proses login, dibatasi 10x/menit
});

Route::middleware(['auth', 'akun.aktif'])->group(function (): void { // wajib login dengan akun aktif
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout'); // keluar
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard'); // halaman awal semua peran
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index'); // katalog untuk semua peran

    Route::middleware('peran:anggota')->group(function (): void { // hanya anggota
        Route::get('/pinjaman-saya', [PinjamanSayaController::class, 'index'])->name('pinjaman-saya.index'); // FR-31
    });

    Route::middleware('peran:petugas,petugas_utama')->group(function (): void { // petugas dan petugas utama (FR-03)
        Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('/peminjaman/tambah', [PeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::get('/pencarian/anggota', [PencarianController::class, 'anggota'])->name('pencarian.anggota'); // JSON untuk form
        Route::get('/pencarian/koleksi', [PencarianController::class, 'koleksi'])->name('pencarian.koleksi'); // JSON untuk form
        Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('/peminjaman/riwayat', [PeminjamanController::class, 'riwayat'])->name('peminjaman.riwayat');
        Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])
            ->whereNumber('peminjaman')->name('peminjaman.show');
        Route::get('/peminjaman/{peminjaman}/ubah', [PeminjamanController::class, 'edit'])
            ->whereNumber('peminjaman')->name('peminjaman.edit');
        Route::put('/peminjaman/{peminjaman}', [PeminjamanController::class, 'update'])
            ->whereNumber('peminjaman')->name('peminjaman.update');
        Route::delete('/peminjaman/{peminjaman}', [PeminjamanController::class, 'destroy'])
            ->whereNumber('peminjaman')->name('peminjaman.destroy');
        Route::post('/peminjaman/{peminjaman}/pengembalian', [PengembalianController::class, 'store'])
            ->whereNumber('peminjaman')->name('pengembalian.store');

        Route::get('/koleksi', [KoleksiController::class, 'index'])->name('koleksi.index');
        Route::get('/koleksi/tambah', [KoleksiController::class, 'create'])->name('koleksi.create');
        Route::post('/koleksi', [KoleksiController::class, 'store'])->name('koleksi.store');
        Route::get('/koleksi/ekspor', [KoleksiController::class, 'ekspor'])->name('koleksi.ekspor');
        Route::post('/koleksi/impor', [KoleksiController::class, 'impor'])->name('koleksi.impor');
        Route::get('/koleksi/{koleksi}/ubah', [KoleksiController::class, 'edit'])->whereNumber('koleksi')->name('koleksi.edit');
        Route::put('/koleksi/{koleksi}', [KoleksiController::class, 'update'])->whereNumber('koleksi')->name('koleksi.update');
        Route::delete('/koleksi/{koleksi}', [KoleksiController::class, 'destroy'])->whereNumber('koleksi')->name('koleksi.destroy');

        Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
        Route::get('/anggota/tambah', [AnggotaController::class, 'create'])->name('anggota.create');
        Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
        Route::get('/anggota/{anggota}/ubah', [AnggotaController::class, 'edit'])->whereNumber('anggota')->name('anggota.edit');
        Route::put('/anggota/{anggota}', [AnggotaController::class, 'update'])->whereNumber('anggota')->name('anggota.update');
        Route::delete('/anggota/{anggota}', [AnggotaController::class, 'destroy'])->whereNumber('anggota')->name('anggota.destroy');

        Route::get('/jenis-koleksi', [JenisKoleksiController::class, 'index'])->name('jenis-koleksi.index');
        Route::post('/jenis-koleksi', [JenisKoleksiController::class, 'store'])->name('jenis-koleksi.store');
        Route::put('/jenis-koleksi/{jenisKoleksi}', [JenisKoleksiController::class, 'update'])
            ->whereNumber('jenisKoleksi')->name('jenis-koleksi.update');
        Route::delete('/jenis-koleksi/{jenisKoleksi}', [JenisKoleksiController::class, 'destroy'])
            ->whereNumber('jenisKoleksi')->name('jenis-koleksi.destroy');
    });

    Route::middleware('peran:petugas_utama')->group(function (): void { // hanya petugas utama (FR-27 sampai FR-29)
        Route::get('/petugas', [PetugasController::class, 'index'])->name('petugas.index');
        Route::get('/petugas/tambah', [PetugasController::class, 'create'])->name('petugas.create');
        Route::post('/petugas', [PetugasController::class, 'store'])->name('petugas.store');
        Route::get('/petugas/{petugas}/ubah', [PetugasController::class, 'edit'])->whereNumber('petugas')->name('petugas.edit');
        Route::put('/petugas/{petugas}', [PetugasController::class, 'update'])->whereNumber('petugas')->name('petugas.update');
        Route::patch('/petugas/{petugas}/status', [PetugasController::class, 'ubahStatus'])
            ->whereNumber('petugas')->name('petugas.status');
        Route::delete('/petugas/{petugas}', [PetugasController::class, 'destroy'])->whereNumber('petugas')->name('petugas.destroy');
    });
});
