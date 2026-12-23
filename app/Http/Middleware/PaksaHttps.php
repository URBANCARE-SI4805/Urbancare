<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memaksa HTTPS di production.
 *
 * Koneksi dari Cloudflare ke server bisa saja HTTP walaupun pengunjung memakai HTTPS,
 * jadi skema asli pengunjung dibaca dari header CF-Visitor agar tidak terjadi redirect loop.
 * Permintaan tanpa header itu (misalnya health check) dibiarkan apa adanya.
 */
class PaksaHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction()) {
            return $next($request);
        }

        $pengunjung = json_decode((string) $request->header('CF-Visitor'), true);
        $skema = is_array($pengunjung) ? ($pengunjung['scheme'] ?? null) : null;

        if ($skema === 'http') {
            return redirect()->away(
                'https://'.$request->getHttpHost().$request->getRequestUri(),
                $request->isMethodSafe() ? 301 : 308,
            );
        }

        if ($skema === 'https') {
            // Membuat URL, redirect, dan cookie sesi ikut memakai HTTPS.
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}
