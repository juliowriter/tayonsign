<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="account-body accountbg wl-dark ss-auth">
@include('layouts.partials.theme-script')
<div class="ss-auth-top">
    <a href="{{ \App\Support\Seo::url('home') }}" class="ss-topbar-link"><i class="mdi mdi-arrow-left"></i> {{ __('Back to TayonSign') }}</a>
    <span>
        @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
            <a href="{{ \App\Support\Seo::page() ? \App\Support\Seo::url(\App\Support\Seo::page(), $code) : route('locale', $code) }}" hreflang="{{ \App\Support\Seo::HREFLANG[$code] }}" class="ss-topbar-link {{ app()->getLocale() === $code ? 'font-weight-bold' : '' }}">{{ strtoupper(substr($code, 0, 2)) }}</a>
        @endforeach
        <a href="javascript:void(0)" onclick="wlToggleTheme()" class="ss-topbar-link ml-2"><i class="js-theme-icon mdi mdi-white-balance-sunny"></i></a>
    </span>
</div>
<div class="container">
    <div class="row vh-100">
        <div class="col-12 align-self-center">
            <div class="auth-page">
                <div class="card auth-card shadow-lg">
                    <div class="card-body">
                        <div class="px-3">
                            <div class="auth-logo-box text-center">
                                <a href="{{ \App\Support\Seo::url('home') }}" class="logo logo-admin"><img src="{{ asset('images/logo.png') }}" height="55" alt="Tayon" class="auth-logo"></a>
                                <div class="ss-auth-sub">TayonSign</div>
                            </div>
                            {{ $slot ?? '' }}
                            @yield('content')
                        </div>
                    </div>
                </div>
                <div class="ss-auth-legal text-center">
                    <a href="{{ \App\Support\Seo::url('terms') }}">{{ __('Service Terms') }}</a>
                    · <a href="{{ \App\Support\Seo::tayonUrl('terms-of-use') }}" target="_blank" rel="noopener">{{ __('Terms of Use') }}</a>
                    · <a href="{{ \App\Support\Seo::tayonUrl('privacy-policy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>
@include('layouts.partials.scripts')
</body>
</html>
