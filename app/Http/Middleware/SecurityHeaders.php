<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** HSTS, framing, sniffing and referrer policy on every response. Signing pages cannot be framed. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $h->set('X-Content-Type-Options', 'nosniff');
        // the Tayon launch carries a one-time code in its URL: never send it as a referrer
        $h->set('Referrer-Policy', $request->is('tayon/*') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        if ($request->is('tayon/*')) {
            $h->set('Cache-Control', 'no-store, private');
        } elseif ($request->is('s/*', 'e/*', 'verify*', 'admin*', 'account*')) {
            $h->set('Cache-Control', $h->get('Cache-Control') && str_contains($h->get('Cache-Control'), 'no-store') ? $h->get('Cache-Control') : 'private, no-cache');
        }

        return $response;
    }
}
