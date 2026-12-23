<?php

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\EnsureGuestToken;
use App\Http\Middleware\EnsureNotBlocked;
use App\Http\Middleware\LegacyHostRedirect;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SeoHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted proxies: config/trustedproxy.php (read by Laravel's TrustProxies middleware)
        $middleware->encryptCookies(except: ['ss_guest']);
        $middleware->prepend(LegacyHostRedirect::class);  // global: before routing, so unknown paths redirect too
        $middleware->web(append: [
            EnsureGuestToken::class,
            SetLocale::class,
            EnsureNotBlocked::class,
            SeoHeaders::class,
            SecurityHeaders::class,
        ]);
        $middleware->alias(['admin' => AdminOnly::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => \App\Support\Seo::url('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
