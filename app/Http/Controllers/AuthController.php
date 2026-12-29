<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Mengatur proses login dan logout (FR-01, FR-02, SD-4).
 */
class AuthController extends Controller
{
    /**
     * Menampilkan form login.
     *
     * Saat APP_ENV=local, halaman juga menampilkan tombol akun uji dari seeder agar email dan
     * password dapat diisi dengan sekali klik. Di lingkungan lain tombol tidak ditampilkan.
     *
     * @return View Halaman login.
     */
    public function create(): View
    {
        return view('auth.login', [ // resources/views/auth/login.blade.php
            'akunUji' => app()->isLocal() ? $this->akunUji() : [], // kosong di luar lingkungan lokal
        ]);
    }

    /**
     * Daftar akun uji dari DatabaseSeeder (BAB 10.3) untuk tombol isi cepat.
     *
     * @return list<array{label: string, email: string, password: string}>
     */
    private function akunUji(): array
    {
        $password = DatabaseSeeder::PASSWORD; // password semua akun uji

        return [
            ['label' => 'Petugas utama', 'email' => 'utama@perpus.test', 'password' => $password],
            ['label' => 'Petugas', 'email' => 'petugas@perpus.test', 'password' => $password],
            ['label' => 'Petugas 2', 'email' => 'petugas2@perpus.test', 'password' => $password],
            ['label' => 'Anggota 1', 'email' => 'anggota1@perpus.test', 'password' => $password],
            ['label' => 'Anggota 2', 'email' => 'anggota2@perpus.test', 'password' => $password],
            ['label' => 'Anggota 3', 'email' => 'anggota3@perpus.test', 'password' => $password],
        ];
    }

    /**
     * Memeriksa email, password, dan status akun, lalu membuka dashboard (FR-01).
     *
     * @param  Request  $request  Permintaan berisi email dan password.
     * @return RedirectResponse Ke dashboard, atau kembali ke login.
     */
    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'string'], // email wajib diisi
            'password' => ['required', 'string'], // password wajib diisi
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::attempt($kredensial)) { // Laravel Auth mencari akun dan mencocokkan hash password
            return back()
                ->withErrors(['email' => 'Email atau password salah.']) // pesan sama untuk email maupun password salah
                ->onlyInput('email'); // email tetap terisi, password dikosongkan
        }

        /** @var User $user */
        $user = Auth::user(); // pengguna yang password-nya cocok

        if (! $user->aktif) { // akun dinonaktifkan petugas utama
            Auth::logout(); // batalkan login

            return back()
                ->withErrors(['email' => 'Akun ini tidak aktif.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate(); // buat ulang session untuk mencegah pencurian session

        return redirect()->route('dashboard'); // dashboard sesuai peran
    }

    /**
     * Mengeluarkan pengguna dari aplikasi.
     *
     * @param  Request  $request  Permintaan logout.
     * @return RedirectResponse Ke halaman login.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout(); // hapus status login

        $request->session()->invalidate(); // hapus seluruh isi session
        $request->session()->regenerateToken(); // buat token CSRF baru

        return redirect()->route('login'); // kembali ke halaman login
    }
}
