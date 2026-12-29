<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KoleksiController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengembalianController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Rancangan route: BAB 5.2.3 dokumen desain.
| Umum: login. Login: katalog dan logout. Petugas: peminjaman, pengembalian, koleksi, anggota, CSV.
*/

Route::get('/', function (Request $request): RedirectResponse { // alamat awal diarahkan sesuai status login
    $user = $request->user(); // null jika belum login

    if ($user === null) {
        return redirect()->route('login'); // belum login: ke halaman login
    }

    return redirect()->route($user->adalahPetugas() ? 'peminjaman.index' : 'katalog.index'); // sesuai peran
});

Route::middleware('guest')->group(function (): void { // hanya untuk yang belum login
    Route::get('/login', [AuthController::class, 'create'])->name('login'); // form login
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1'); // proses login, dibatasi 10x/menit
});

Route::middleware('auth')->group(function (): void { // wajib login
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout'); // keluar
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index'); // katalog untuk semua peran

    Route::middleware('peran:petugas')->group(function (): void { // hanya petugas (FR-03)
        Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('/peminjaman/tambah', [PeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])
            ->whereNumber('peminjaman')->name('peminjaman.show');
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
    });
});
