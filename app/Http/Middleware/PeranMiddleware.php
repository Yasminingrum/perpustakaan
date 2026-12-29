<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi route hanya untuk peran tertentu (FR-03, langkah 22).
 *
 * Contoh pemakaian di route: ->middleware('peran:petugas').
 */
class PeranMiddleware
{
    /**
     * Meneruskan permintaan jika peran pengguna diizinkan, atau menolak dengan 403.
     *
     * @param  Request  $request  Permintaan yang masuk.
     * @param  Closure(Request): Response  $next  Lapisan berikutnya.
     * @param  string  ...$peranDiizinkan  Nilai peran yang boleh masuk, misalnya "petugas".
     * @return Response Respons dari lapisan berikutnya.
     */
    public function handle(Request $request, Closure $next, string ...$peranDiizinkan): Response
    {
        $user = $request->user(); // pengguna yang sedang login

        if (! $user instanceof User || ! in_array($user->peran->value, $peranDiizinkan, true)) { // peran tidak cocok
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.'); // halaman 403 berbahasa Indonesia
        }

        return $next($request); // peran cocok: lanjutkan
    }
}
