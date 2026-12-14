<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Cegah situs ditampilkan di dalam situs lain (clickjacking)
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Dilewati saat `npm run dev` (aset dari server Vite) dan di halaman debug Laravel
        if (! Vite::isRunningHot() && ! (config('app.debug') && $response->isServerError())) {
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self'",
                "style-src 'self'",
                "font-src 'self'",
                "img-src 'self' data: https://www.google.com https://*.gstatic.com",
                "connect-src 'self'",
                "form-action 'self' https://accounts.google.com",
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'none'",
            ]));
        }

        return $response;
    }
}
