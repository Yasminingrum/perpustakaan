<?php

use App\Http\Middleware\PeranMiddleware;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => PeranMiddleware::class, // dipakai sebagai ->middleware('peran:petugas')
        ]);

        $middleware->redirectGuestsTo(fn (): string => route('login')); // belum login: ke halaman login

        $middleware->redirectUsersTo(function (Request $request): string { // sudah login membuka /login
            $user = $request->user();

            return $user instanceof User && $user->adalahPetugas()
                ? route('peminjaman.index') // petugas ke daftar peminjaman
                : route('katalog.index'); // anggota ke katalog
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
