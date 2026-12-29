<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan pengguna yang akunnya dinonaktifkan saat masih login (FR-28).
 */
class AkunAktifMiddleware
{
    /**
     * Meneruskan permintaan jika akun aktif; jika tidak, mengakhiri session dan membuka halaman login.
     *
     * @param  Request  $request  Permintaan masuk.
     * @param  Closure(Request): Response  $next  Middleware berikutnya.
     * @return Response Respons halaman, atau pengalihan ke login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user(); // akun yang sedang login

        if ($user instanceof User && ! $user->aktif) { // akun sudah dinonaktifkan petugas utama
            Auth::logout(); // hapus status login
            $request->session()->invalidate(); // hapus seluruh isi session
            $request->session()->regenerateToken(); // buat token CSRF baru

            return redirect()->route('login')->withErrors(['email' => 'Akun ini tidak aktif.']); // beri tahu alasannya
        }

        return $next($request); // akun aktif: lanjutkan
    }
}
