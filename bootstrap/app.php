<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsurePinIsVerified;
use App\Http\Middleware\RedirectAsJson;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->appendToGroup('web', RedirectAsJson::class);

        // Keluar dan mengunci harus selalu berhasil, walau token di halaman sudah basi.
        // Cookie sesi SameSite=Lax tetap mencegah situs lain memicunya.
        $middleware->validateCsrfTokens(except: ['logout', 'lock']);

        $middleware->alias([
            'pin.verified' => EnsurePinIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token form kedaluwarsa: muat ulang halaman asal, bukan tampilkan "419 Page Expired"
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $e->getPrevious() instanceof TokenMismatchException || $request->ajax() || $request->expectsJson()) {
                return null;
            }

            $message = 'Halaman sudah kedaluwarsa. Silakan coba lagi.';

            return redirect()->back(fallback: route('login'))
                ->with('error', $message)
                ->withErrors(['pin' => $message]);
        });
    })->create();
