<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="wl-dark ss-app ss-signbody">
@include('layouts.partials.theme-script')
<div class="ss-signtop">
    <a href="{{ \App\Support\Seo::url('home') }}" class="ss-brand-mobile" target="_blank" rel="noopener"><i class="mdi mdi-draw"></i> TayonSign</a>
    <span class="d-flex align-items-center" style="gap:.6rem">
        <span class="ss-muted small d-none d-sm-inline"><i class="mdi mdi-lock-outline"></i> {{ __('Secure signing') }}</span>
        @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
            <a href="{{ route('locale', $code) }}" class="ss-topbar-link small {{ app()->getLocale() === $code ? 'font-weight-bold' : '' }}" hreflang="{{ \App\Support\Seo::HREFLANG[$code] }}">{{ strtoupper(substr($code, 0, 2)) }}</a>
        @endforeach
        <a href="javascript:void(0)" onclick="wlToggleTheme()" class="ss-topbar-link" title="{{ __('Toggle theme') }}"><i class="js-theme-icon mdi mdi-white-balance-sunny"></i></a>
    </span>
</div>
<main class="ss-signmain ss-root">
    {{ $slot }}
</main>
<footer class="ss-footer">
    <p class="ss-footer-disclaimer">{{ trans('marketing.common.disclaimer') }}</p>
    <div>TayonSign · <a href="{{ \App\Support\Seo::tayonUrl() }}" target="_blank" rel="noopener">Tayon</a>
        · <a href="{{ \App\Support\Seo::url('disclosure') }}" target="_blank">{{ \App\Support\Seo::label('disclosure') }}</a>
        · <a href="{{ \App\Support\Seo::url('terms') }}" target="_blank">{{ \App\Support\Seo::label('terms') }}</a>
        · <a href="{{ \App\Support\Seo::tayonUrl('privacy-policy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a></div>
</footer>
@include('layouts.partials.scripts')
</body>
</html>
