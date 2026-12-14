<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Form dikirim lewat fetch. Kirim tujuan redirect sebagai JSON, supaya browser
 * yang membukanya dan pesan flash tidak habis terpakai oleh fetch.
 */
class RedirectAsJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->ajax() && $response instanceof RedirectResponse) {
            return response()->json(['redirect' => $response->getTargetUrl()])
                ->withHeaders(['Cache-Control' => 'no-store, private']);
        }

        return $response;
    }
}
