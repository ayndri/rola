<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'device' => \App\Http\Middleware\EnsureDeviceKey::class,
            'pemilik' => \App\Http\Middleware\EnsurePemilik::class,
            'aktif' => \App\Http\Middleware\EnsureAkunAktif::class,
        ]);
        // Vercel meneruskan request lewat proxy; tanpa ini redirect dan URL dibuat dengan http://.
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dasbor'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Log Vercel memotong pesan panjang dari depan, sehingga baris utama error hilang tertimpa stack trace.
        // Di Vercel cukup catat ringkasan satu baris; di laptop tetap log lengkap.
        $exceptions->report(function (Throwable $e) {
            if (! env('VERCEL')) {
                return;
            }
            error_log('GALAT '.$e::class.': '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());

            return false;
        });
    })->create();
