<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePemilik
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isPemilik(), 403, 'Halaman ini hanya untuk pemilik toko.');

        return $next($request);
    }
}
