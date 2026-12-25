<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** SPORTA hanya melayani komputer ini. */
class HanyaLokal
{
    public function handle(Request $request, Closure $next): Response
    {
        // REMOTE_ADDR asli, bukan header X-Forwarded-For yang dapat dipalsukan.
        abort_unless(in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true), 403);
        abort_unless(in_array($request->getHost(), config('sporta.host_sah'), true), 403);

        // Excel membuka tautan sendiri dulu tanpa login, lalu mengarahkan browser ke halaman terakhir.
        // Jawab dengan halaman kosong supaya browser tetap menuju alamat scan yang benar.
        if (preg_match('/ms-office|microsoft office|msoffice|excel/i', (string) $request->userAgent())) {
            return response('<html><head><meta http-equiv="refresh" content="0"></head><body></body></html>');
        }

        $respons = $next($request);
        $respons->headers->set('X-Content-Type-Options', 'nosniff');
        $respons->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $respons->headers->set('Referrer-Policy', 'same-origin');

        return $respons;
    }
}
