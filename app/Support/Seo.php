<?php

namespace App\Support;

/**
 * Public, indexable "marketing" pages: one URL per page and locale (hreflang alternates),
 * plus the robots policy for everything else. Copy lives in lang/{locale}/marketing.php.
 */
class Seo
{
    /** app locale => hreflang / og:locale */
    public const HREFLANG = ['en' => 'en', 'pt_BR' => 'pt-BR', 'es' => 'es'];

    public const OG_LOCALE = ['en' => 'en_US', 'pt_BR' => 'pt_BR', 'es' => 'es_ES'];

    /** page => [locale => path] */
    public const PAGES = [
        'home' => ['en' => '', 'pt_BR' => 'pt-br', 'es' => 'es'],
        'how' => ['en' => 'how-it-works', 'pt_BR' => 'pt-br/como-funciona', 'es' => 'es/como-funciona'],
        'verify' => ['en' => 'verify', 'pt_BR' => 'pt-br/verificar', 'es' => 'es/verificar'],
        'legal' => ['en' => 'is-electronic-signature-legal', 'pt_BR' => 'pt-br/assinatura-eletronica-e-valida', 'es' => 'es/firma-electronica-es-legal'],
        'real_estate' => ['en' => 'real-estate-electronic-signature', 'pt_BR' => 'pt-br/assinatura-eletronica-imobiliaria', 'es' => 'es/firma-electronica-inmobiliaria'],
        'contracts' => ['en' => 'sign-contracts-online', 'pt_BR' => 'pt-br/assinar-contratos-online', 'es' => 'es/firmar-contratos-en-linea'],
        'hr' => ['en' => 'hr-onboarding-esignature', 'pt_BR' => 'pt-br/assinatura-documentos-rh', 'es' => 'es/firma-documentos-rrhh'],
        'small_business' => ['en' => 'free-esignature-small-business', 'pt_BR' => 'pt-br/assinatura-eletronica-gratis-empresas', 'es' => 'es/firma-electronica-gratis-empresas'],
        'security' => ['en' => 'security', 'pt_BR' => 'pt-br/seguranca', 'es' => 'es/seguridad'],
        'terms' => ['en' => 'service-terms', 'pt_BR' => 'pt-br/termos-do-servico', 'es' => 'es/terminos-del-servicio'],
        'disclosure' => ['en' => 'esign-disclosure', 'pt_BR' => 'pt-br/divulgacao-assinatura-eletronica', 'es' => 'es/divulgacion-firma-electronica'],
    ];

    /** Use-case landing pages (upload box + steps + body + FAQ). */
    public const USECASES = ['real_estate', 'contracts', 'hr', 'small_business'];

    /** Long-form article pages (sections + FAQ). */
    public const ARTICLES = ['how', 'legal', 'security', 'terms', 'disclosure'];

    /** Shown in the footer's legal row instead of the main link list. */
    public const LEGAL = ['terms', 'disclosure', 'security'];

    /** Routes that may be crawled but should not be indexed. Everything else non-marketing is private. */
    protected const NOINDEX_FOLLOW = ['login', 'register', 'password.request'];

    public static function url(string $page, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = self::PAGES[$page][$locale] ?? self::PAGES[$page]['en'] ?? '';

        return url($path === '' ? '/' : $path);
    }

    /**
     * The canonical address of a page: always on APP_URL (sign.tayon.app), whichever host served the request.
     * Used for canonical/hreflang/og:url, the sitemap and JSON-LD. Navigation keeps url() so visitors on an
     * alternate host (an old domain, for example) stay on it.
     */
    public static function canonical(string $page, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = self::PAGES[$page][$locale] ?? self::PAGES[$page]['en'] ?? '';

        return rtrim((string) config('app.url'), '/').($path === '' ? '' : '/'.ltrim($path, '/'));
    }

    /** The marketing page of the current request, or null. */
    public static function page(): ?string
    {
        return request()->route()?->defaults['seo_page'] ?? null;
    }

    /** hreflang => url, including x-default (English). */
    public static function alternates(string $page): array
    {
        $out = [];
        foreach (self::HREFLANG as $locale => $tag) {
            $out[$tag] = self::canonical($page, $locale);
        }
        $out['x-default'] = self::canonical($page, 'en');

        return $out;
    }

    public static function robots(): string
    {
        if (! config('app.indexable')) {
            return 'noindex, nofollow';
        }
        if (self::page()) {
            return 'index, follow, max-image-preview:large, max-snippet:-1';
        }

        return request()->routeIs(...self::NOINDEX_FOLLOW) ? 'noindex, follow' : 'noindex, nofollow';
    }

    public static function indexable(): bool
    {
        return config('app.indexable') && self::page() !== null;
    }

    /** ['title' => ..., 'description' => ...] for a page in the current locale. */
    public static function meta(string $page): array
    {
        return [
            'title' => trans("marketing.meta.$page.title"),
            'description' => trans("marketing.meta.$page.description"),
        ];
    }

    /** Short nav label of a page in the current locale. */
    public static function label(string $page): string
    {
        return trans("marketing.nav.$page");
    }

    /** Everything a crawler needs about the URLs: [url, alternates] for each page × locale. */
    public static function sitemap(): array
    {
        $rows = [];
        foreach (array_keys(self::PAGES) as $page) {
            foreach (array_keys(self::HREFLANG) as $locale) {
                $rows[] = ['url' => self::canonical($page, $locale), 'alternates' => self::alternates($page), 'page' => $page];
            }
        }

        return $rows;
    }

    /** schema.org graph for a marketing page. */
    public static function jsonLd(string $page): array
    {
        $locale = app()->getLocale();
        $home = self::canonical('home');
        $org = [
            '@type' => 'Organization',
            '@id' => 'https://tayon.ai/#organization',
            'name' => 'Tayon',
            'url' => 'https://tayon.ai',
            'logo' => asset('images/logo.png'),
        ];
        $app = [
            '@type' => 'WebApplication',
            '@id' => self::canonical('home', 'en').'#app',
            'name' => trans('marketing.app_name'),
            'alternateName' => ['TayonSign', 'Tayon TayonSign', 'Tayon e-signature'],
            'url' => $home,
            'description' => trans('marketing.meta.home.description'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Any (web browser)',
            'browserRequirements' => 'Requires JavaScript',
            'inLanguage' => array_values(self::HREFLANG),
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            'featureList' => trans('marketing.features_list'),
            'publisher' => ['@id' => 'https://tayon.ai/#organization'],
            'image' => self::ogImage(),
        ];
        $meta = self::meta($page);
        $webpage = [
            '@type' => 'WebPage',
            '@id' => self::canonical($page).'#webpage',
            'url' => self::canonical($page),
            'name' => $meta['title'],
            'description' => $meta['description'],
            'inLanguage' => self::HREFLANG[$locale] ?? 'en',
            'isPartOf' => ['@type' => 'WebSite', '@id' => self::canonical('home', 'en').'#website', 'name' => trans('marketing.app_name'), 'url' => self::canonical('home', 'en')],
            'about' => ['@id' => self::canonical('home', 'en').'#app'],
        ];

        $graph = [$org, $app, $webpage];

        $faq = self::faq($page);
        if ($faq) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => self::canonical($page).'#faq',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $faq),
            ];
        }

        if ($page !== 'home') {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => trans('marketing.app_name'), 'item' => $home],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => self::label($page), 'item' => self::canonical($page)],
                ],
            ];
        }

        if (in_array($page, ['home', ...self::USECASES], true)) {
            $steps = $page === 'home' ? trans('marketing.home.steps') : trans("marketing.pages.$page.steps");
            $graph[] = [
                '@type' => 'HowTo',
                'name' => $page === 'home' ? trans('marketing.home.how_title') : trans("marketing.pages.$page.steps_title"),
                'step' => array_map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'name' => $s['t'], 'text' => $s['d']], $steps, array_keys($steps)),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /** FAQ entries shown on a page ([q, a] list), or []. */
    public static function faq(string $page): array
    {
        $key = $page === 'home' ? 'marketing.home.faq' : "marketing.pages.$page.faq";
        $faq = trans($key);
        if ($faq === $key) {
            return [];
        }

        return is_array($faq) ? $faq : [];
    }

    /** A page on tayon.ai in the given locale (tayon.ai uses /pt-br/ and /es/ prefixes). */
    public static function tayonUrl(string $path = '', ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $prefix = ['pt_BR' => 'pt-br/', 'es' => 'es/'][$locale] ?? '';

        return 'https://tayon.ai/'.$prefix.ltrim($path, '/');
    }

    public static function ogImage(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $file = 'images/og-'.str_replace('_', '-', strtolower($locale)).'.png';

        return file_exists(public_path($file)) ? asset($file) : asset('images/og-en.png');
    }
}
