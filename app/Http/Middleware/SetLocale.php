<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = ['en' => 'English', 'pt_BR' => 'Português', 'es' => 'Español'];

    public function handle(Request $request, Closure $next): Response
    {
        // Marketing URLs (/pt-br, /es/…) carry their language: it wins and sticks for the session,
        // so the Livewire requests that follow stay in the same language.
        $forced = $request->route()?->defaults['seo_locale'] ?? null;
        if ($forced && array_key_exists($forced, self::LOCALES)) {
            if ($request->session()->get('locale') !== $forced) {
                $request->session()->put('locale', $forced);
            }
            app()->setLocale($forced);

            return $next($request);
        }

        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? self::browserLocale($request);

        app()->setLocale(array_key_exists($locale, self::LOCALES) ? $locale : 'en');

        return $next($request);
    }

    public static function browserLocale(Request $request, ?string $fallback = 'en'): ?string
    {
        foreach ($request->getLanguages() as $lang) {
            $lang = strtolower(str_replace('-', '_', $lang));
            if (str_starts_with($lang, 'pt')) {
                return 'pt_BR';
            }
            if (str_starts_with($lang, 'es')) {
                return 'es';
            }
            if (str_starts_with($lang, 'en')) {
                return 'en';
            }
        }

        return $fallback;
    }
}
