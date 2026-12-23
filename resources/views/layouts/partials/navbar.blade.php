@php
    $is = fn (...$p) => request()->routeIs(...$p);
    $items = [
        ['url' => \App\Support\Seo::url('home'), 'match' => ['home', 'seo.home.*', 'envelopes.edit'], 'icon' => 'mdi mdi-file-plus-outline', 'label' => __('New document')],
        ['route' => 'envelopes.index', 'match' => ['envelopes.index', 'envelopes.show'], 'icon' => 'mdi mdi-file-document-edit-outline', 'label' => __('My documents')],
    ];
    if (auth()->check()) {
        $items[] = ['route' => 'templates.index', 'match' => ['templates.*'], 'icon' => 'mdi mdi-content-save-outline', 'label' => __('Templates')];
    }
    $items[] = ['url' => \App\Support\Seo::url('verify'), 'match' => ['seo.verify.*', 'verify.*'], 'icon' => 'mdi mdi-check-decagram', 'label' => \App\Support\Seo::label('verify')];
    $items[] = ['url' => \App\Support\Seo::url('how'), 'match' => ['seo.how.*'], 'icon' => 'mdi mdi-shield-check-outline', 'label' => \App\Support\Seo::label('how')];
    if (auth()->check()) {
        $items[] = ['route' => 'account', 'match' => ['account'], 'icon' => 'mdi mdi-account-circle-outline', 'label' => __('Account')];
    }
    $admin = auth()->user()?->is_admin ? [
        ['route' => 'admin.dashboard', 'match' => ['admin.dashboard'], 'icon' => 'mdi mdi-view-dashboard-outline', 'label' => __('Dashboard')],
        ['route' => 'admin.envelopes', 'match' => ['admin.envelopes*'], 'icon' => 'mdi mdi-file-certificate-outline', 'label' => __('Envelopes')],
        ['route' => 'admin.abuse', 'match' => ['admin.abuse'], 'icon' => 'mdi mdi-alert-octagon-outline', 'label' => __('Abuse queue')],
        ['route' => 'admin.users', 'match' => ['admin.users*'], 'icon' => 'mdi mdi-account-multiple-outline', 'label' => __('Users')],
        ['route' => 'admin.emails', 'match' => ['admin.emails'], 'icon' => 'mdi mdi-email-outline', 'label' => __('Email log')],
        ['route' => 'admin.health', 'match' => ['admin.health'], 'icon' => 'mdi mdi-heart-pulse', 'label' => __('System health')],
        ['route' => 'admin.promos', 'match' => ['admin.promos'], 'icon' => 'mdi mdi-bullhorn-outline', 'label' => __('Promo boxes')],
    ] : [];
@endphp
<div class="app-navbar-container active-menu ss-navbar">
    <div class="app-navbar-logo-wrapper logo-desktop">
        <a href="{{ \App\Support\Seo::url('home') }}" class="ss-brand">
            <img class="logo-default" src="{{ asset('images/logo.png') }}" alt="Tayon">
            <span class="ss-brand-sub logo-default">TayonSign</span>
            <span class="logo-small ss-logo-small" style="display:none;"><i class="mdi mdi-draw"></i></span>
        </a>
    </div>

    <nav class="app-navbar-menu" style="display: none">
        @foreach ($items as $item)
            <div class="app-menu-item {{ $is(...$item['match']) ? 'active-menu-item' : '' }}">
                <a href="{{ $item['url'] ?? route($item['route']) }}" class="menu-icon {{ $is(...$item['match']) ? 'active' : '' }}" title="{{ $item['label'] }}">
                    <i class="{{ $item['icon'] }}"></i>
                    <div class="title-box {{ $is(...$item['match']) ? 'active' : '' }}">
                        <h6 class="navbar-title">{{ $item['label'] }}</h6>
                    </div>
                </a>
            </div>
        @endforeach

        @if ($admin)
            <div class="ss-nav-section title-box"><span>{{ __('Admin') }}</span></div>
            @foreach ($admin as $item)
                <div class="app-menu-item {{ $is(...$item['match']) ? 'active-menu-item' : '' }}">
                    <a href="{{ route($item['route']) }}" class="menu-icon {{ $is(...$item['match']) ? 'active' : '' }}" title="{{ $item['label'] }}">
                        <i class="{{ $item['icon'] }}"></i>
                        <div class="title-box {{ $is(...$item['match']) ? 'active' : '' }}">
                            <h6 class="navbar-title">{{ $item['label'] }}</h6>
                        </div>
                    </a>
                </div>
            @endforeach
        @endif
    </nav>

    {{-- phones only: what the top bar shows on wider screens --}}
    <div class="ss-nav-mobile title-box">
        @guest
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm btn-block ss-btn-signup mb-2">{{ __('Create free account') }}</a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm btn-block ss-btn-signup mb-3">{{ __('Sign in') }}</a>
        @endguest
        <div class="ss-nav-mobile-row">
            <span class="ss-nav-langs">
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ \App\Support\Seo::page() ? \App\Support\Seo::url(\App\Support\Seo::page(), $code) : route('locale', $code) }}" hreflang="{{ \App\Support\Seo::HREFLANG[$code] }}" class="{{ app()->getLocale() === $code ? 'active' : '' }}" title="{{ $label }}">{{ strtoupper(substr($code, 0, 2)) }}</a>
                @endforeach
            </span>
            <a href="javascript:void(0)" onclick="wlToggleTheme()" class="ss-nav-theme" title="{{ __('Toggle theme') }}"><i class="js-theme-icon mdi mdi-white-balance-sunny"></i></a>
        </div>
    </div>

    <div class="ss-navbar-foot title-box">
        @include('partials.promo', ['promoKey' => 'sidebar'])
        <a href="https://tayon.ai" target="_blank" rel="noopener">{{ __('A free tool by Tayon') }}</a>
    </div>
</div>
