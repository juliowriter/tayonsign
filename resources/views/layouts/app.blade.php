<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="wl-dark ss-app">
@include('layouts.partials.theme-script')

<div class="page-wrapper">
    @include('layouts.partials.navbar')
    <div class="inner-page-wrapper">
        @include('layouts.partials.topbar')
        <div class="page-content-tab">
            <div class="container-fluid main-container ss-root">
                @php
                    $seoP = \App\Support\Seo::page();
                    $pref = $seoP ? \App\Http\Middleware\SetLocale::browserLocale(request(), null) : null;
                @endphp
                @if ($seoP && $pref && $pref !== app()->getLocale())
                    <div class="ss-lang-offer" x-data="{ show: (function () { try { return localStorage.getItem('ssLangOffer') !== '0'; } catch (e) { return true; } })() }" x-show="show" x-cloak>
                        <i class="mdi mdi-translate"></i>
                        <a href="{{ \App\Support\Seo::url($seoP, $pref) }}" hreflang="{{ \App\Support\Seo::HREFLANG[$pref] }}" lang="{{ \App\Support\Seo::HREFLANG[$pref] }}">{{ trans('marketing.lang_offer', [], $pref) }}</a>
                        <button type="button" aria-label="{{ __('Close') }}" x-on:click="show = false; try { localStorage.setItem('ssLangOffer', '0'); } catch (e) {}"><i class="mdi mdi-close"></i></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                {{ $slot ?? '' }}
                @yield('content')
            </div>
            <footer class="ss-footer">
                <nav class="ss-footer-links" aria-label="{{ trans('marketing.common.related') }}">
                    @foreach (array_keys(\App\Support\Seo::PAGES) as $p)
                        @continue(in_array($p, \App\Support\Seo::LEGAL, true))
                        <a href="{{ \App\Support\Seo::url($p) }}">{{ \App\Support\Seo::label($p) }}</a>
                    @endforeach
                </nav>
                <p class="ss-footer-disclaimer">{{ trans('marketing.common.disclaimer') }}</p>
                <div class="ss-footer-langs">
                    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                        <a href="{{ \App\Support\Seo::url(\App\Support\Seo::page() ?? 'home', $code) }}" hreflang="{{ \App\Support\Seo::HREFLANG[$code] }}" lang="{{ \App\Support\Seo::HREFLANG[$code] }}" class="{{ app()->getLocale() === $code ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
                <div>© {{ date('Y') }} <a href="{{ \App\Support\Seo::tayonUrl() }}" target="_blank" rel="noopener">Tayon</a> · {{ trans('marketing.app_name') }}
                    @foreach (\App\Support\Seo::LEGAL as $p)
                        · <a href="{{ \App\Support\Seo::url($p) }}">{{ \App\Support\Seo::label($p) }}</a>
                    @endforeach
                    · <a href="{{ \App\Support\Seo::tayonUrl('terms-of-use') }}" target="_blank" rel="noopener">{{ __('Terms of Use') }}</a>
                    · <a href="{{ \App\Support\Seo::tayonUrl('privacy-policy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a></div>
            </footer>
        </div>
    </div>
</div>

@include('layouts.partials.scripts')
<script>
    $(function () {
        var $nav = $('.app-navbar-container');
        function apply() {
            var collapsed = $nav.hasClass('collapsed-menu');
            $nav.css('min-width', collapsed ? '58px' : '12rem');
            $nav.find('.title-box')[collapsed ? 'hide' : 'show']();
            $nav.find('.logo-default')[collapsed ? 'hide' : 'show']();
            $nav.find('.logo-small')[collapsed ? 'show' : 'hide']();
        }
        $('.app-navbar-menu').css('display', 'block');
        if ($(window).width() < 900) { $nav.addClass('collapsed-menu').removeClass('active-menu'); }
        else {
            try { if (localStorage.getItem('ssNavCollapsed') === '1') $nav.addClass('collapsed-menu').removeClass('active-menu'); } catch (e) {}
            apply();
        }
        $('#toggleNavbar').on('click', function () {
            $nav.toggleClass('collapsed-menu').toggleClass('active-menu', !$nav.hasClass('collapsed-menu'));
            if ($(window).width() >= 900) {
                try { localStorage.setItem('ssNavCollapsed', $nav.hasClass('collapsed-menu') ? '1' : '0'); } catch (e) {}
                apply();
            } else {
                $nav.find('.title-box').show(); $nav.find('.logo-default').show(); $nav.find('.logo-small').hide();
                $nav.css('min-width', '');
            }
        });
        // phones: tapping outside the open drawer closes it
        $(document).on('click', function (e) {
            if ($(window).width() >= 900 || !$nav.hasClass('active-menu')) return;
            if ($(e.target).closest('.app-navbar-container, #toggleNavbar').length) return;
            $nav.addClass('collapsed-menu').removeClass('active-menu');
        });
    });
</script>
</body>
</html>
