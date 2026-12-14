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

        if (! $user->pin || ! PinLock::isUnlocked($request, $user)) {
            PinLock::lock($request);

            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['message' => 'Brankas terkunci.'], 423);
            }

            // Pengguna baru wajib buat PIN dulu; sisanya ke layar kunci
            return redirect()->route($user->pin ? 'pin.verify' : 'pin.setup');
        }

        PinLock::touch($request);

        $response = $next($request);

        // Isi brankas tidak boleh tersimpan di cache browser
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
