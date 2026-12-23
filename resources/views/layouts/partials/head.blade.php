<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
    $seoPage = \App\Support\Seo::page();
    $seoMeta = $seoPage ? \App\Support\Seo::meta($seoPage) : null;
    $pageTitle = $seoMeta['title'] ?? ((isset($title) && $title ? $title.' · ' : '').'TayonSign · Tayon');
    $pageDesc = $seoMeta['description'] ?? __('Free electronic signatures: upload a PDF, add signers and fields, and get a sealed, verifiable signed document.');
    $pageUrl = $seoPage ? \App\Support\Seo::canonical($seoPage) : url()->current();
    $loc = app()->getLocale();
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDesc }}">
<meta name="robots" content="{{ \App\Support\Seo::robots() }}">
@if ($seoPage)
    <link rel="canonical" href="{{ $pageUrl }}">
    @foreach (\App\Support\Seo::alternates($seoPage) as $lang => $href)
        <link rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}">
    @endforeach
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ trans('marketing.app_name') }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDesc }}">
<meta property="og:url" content="{{ $pageUrl }}">
<meta property="og:image" content="{{ \App\Support\Seo::ogImage() }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ trans('marketing.app_name') }}">
<meta property="og:locale" content="{{ \App\Support\Seo::OG_LOCALE[$loc] ?? 'en_US' }}">
@if ($seoPage)
    @foreach (\App\Support\Seo::OG_LOCALE as $l => $og)
        @if ($l !== $loc)<meta property="og:locale:alternate" content="{{ $og }}">@endif
    @endforeach
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $pageDesc }}">
<meta name="twitter:image" content="{{ \App\Support\Seo::ogImage() }}">
<meta name="theme-color" content="#0f1220">
<meta name="application-name" content="{{ trans('marketing.app_name') }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=3">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
@if ($seoPage)
    <script type="application/ld+json">{!! json_encode(\App\Support\Seo::jsonLd($seoPage), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="any">
<link rel="icon" href="{{ asset('images/favicon-32.png') }}?v=3" type="image/png" sizes="32x32">
@php $v = config('app.asset_version'); @endphp
<link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('plugins/mdi/css/materialdesignicons.min.css') }}" rel="stylesheet">
<link href="{{ asset('plugins/sweet-alert2/sweetalert2.min.css') }}" rel="stylesheet">
<link href="{{ asset('css/base.css') }}?v={{ $v }}" rel="stylesheet">
<link href="{{ asset('css/app-new-layout.css') }}?v={{ $v }}" rel="stylesheet">
{{-- Tayon theme tokens (same values as the Tayon white label). Dark is the default, light is a per-browser choice. --}}
<style>
    :root {
        --app-bg: #0f1220;
        --app-surface: #171a2b;
        --app-border: #272b40;
        --app-text: #e8eaf2;
        --app-muted: #9aa0b8;
        --app-accent: #6366f1;
        --app-accent-hover: #818cf8;
    }
</style>
<link href="{{ asset('css/app-dark-theme.css') }}?v={{ $v }}" rel="stylesheet">
<link href="{{ asset('css/simplesign.css') }}?v={{ $v }}" rel="stylesheet">
@livewireStyles
@stack('head')
