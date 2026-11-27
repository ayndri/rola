<?php

namespace App\Http\Middleware;

use App\Models\Perangkat;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Perangkat mengirim token Sanctum lewat header X-Device-Key (sesuai kontrak dengan tim hardware).
 */
class EnsureDeviceKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = PersonalAccessToken::findToken((string) $request->header('X-Device-Key'));
        $perangkat = $token?->tokenable;

        if (! $perangkat instanceof Perangkat || ! $perangkat->aktif) {
            return response()->json(['message' => 'Device key tidak valid.'], 401);
        }

        $perangkat->forceFill(['terakhir_aktif' => now()])->save();
        $request->attributes->set('perangkat', $perangkat);

        return $next($request);
    }
}
