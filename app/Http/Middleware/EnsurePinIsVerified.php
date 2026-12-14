<?php

namespace App\Http\Middleware;

use App\Support\PinLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePinIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Pengguna baru: wajib buat PIN dulu
        if (! $user->pin) {
            return redirect()->route('pin.setup');
        }

        // PIN belum dimasukkan di sesi ini: ke layar kunci
        if (! PinLock::isUnlocked($request, $user)) {
            return redirect()->route('pin.verify');
        }

        return $next($request);
    }
}
