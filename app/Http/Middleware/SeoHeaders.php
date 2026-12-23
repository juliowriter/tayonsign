<?php

namespace App\Http\Middleware;

use App\Support\Seo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Everything that is not a public marketing page gets an X-Robots-Tag noindex (also covers CSV, JSON, the stage). */
class SeoHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! Seo::indexable() && ! $response->headers->has('X-Robots-Tag') && ! $request->is('sitemap.xml', 'robots.txt', 'llms.txt', 'llms-full.txt')) {
            $response->headers->set('X-Robots-Tag', Seo::robots());
        }

        return $response;
    }
}
