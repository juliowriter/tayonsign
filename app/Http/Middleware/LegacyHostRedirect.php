<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The app moved from simplesign.tayon.app to sign.tayon.app (2026-11-21). OPTIONAL and off in prod: the owner chose to
 * serve the old host as-is (SS_LEGACY_HOSTS empty; canonical tags point to APP_URL). When hosts are configured,
 * page views get a permanent redirect to the same path on APP_URL, while signed URLs (their signature
 * covers the host they were issued for), Livewire/API calls and form posts are served where they arrive.
 * Other alternate hosts are not touched.
 */
class LegacyHostRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        $legacy = (array) config('simplesign.legacy_hosts', []);
        if (! $legacy || ! in_array(strtolower($request->getHost()), $legacy, true)) {
            return $next($request);
        }
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }
        if ($request->query->has('signature') || $request->is('livewire/*', 'up')) {
            return $next($request);
        }
        $target = rtrim((string) config('app.url'), '/').$request->getRequestUri();

        return redirect()->away($target, 301);
    }
}
