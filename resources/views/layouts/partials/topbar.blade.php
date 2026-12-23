<div class="app-topbar-container">
    <ul>
        <li><i class="mdi mdi-menu" id="toggleNavbar"></i></li>
        <li>
            <div class="app-navbar-logo-wrapper logo-mobile">
                <a href="{{ \App\Support\Seo::url('home') }}" class="ss-brand-mobile"><i class="mdi mdi-draw"></i> TayonSign</a>
            </div>
        </li>
        @if (auth()->user()?->is_admin)
            <li class="topbar-badge d-none d-md-block"><span class="badge badge-danger">{{ __('Administrator') }}</span></li>
        @endif
    </ul>
    <ul>
        {{-- phones: language, theme and sign-up live in the side menu (navbar.blade.php) to keep this bar simple --}}
        <li class="dropdown ss-topbar-wide">
            <a class="nav-link dropdown-toggle ss-topbar-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" title="{{ __('Language') }}">
                <i class="mdi mdi-translate"></i>
                <span class="d-none d-md-inline">{{ \App\Http\Middleware\SetLocale::LOCALES[app()->getLocale()] ?? 'English' }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a class="dropdown-item {{ app()->getLocale() === $code ? 'active' : '' }}" href="{{ \App\Support\Seo::page() ? \App\Support\Seo::url(\App\Support\Seo::page(), $code) : route('locale', $code) }}" hreflang="{{ \App\Support\Seo::HREFLANG[$code] }}">{{ $label }}</a>
                @endforeach
            </div>
        </li>
        <li class="ss-topbar-wide" style="align-items:center;">
            <a href="javascript:void(0)" onclick="wlToggleTheme()" class="nav-link ss-topbar-link" title="{{ __('Toggle theme') }}">
                <i class="js-theme-icon mdi mdi-white-balance-sunny" style="font-size:20px;"></i>
            </a>
        </li>
        @auth
            <li class="dropdown">
                <a class="nav-link dropdown-toggle nav-user ss-topbar-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                    <span class="ss-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="nav-user-name hidden-sm">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }} <i class="mdi mdi-chevron-down"></i></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="{{ route('account') }}"><i class="mdi mdi-account mr-1"></i>{{ __('Account') }}</a>
                    <a class="dropdown-item" href="{{ route('envelopes.index') }}"><i class="mdi mdi-file-document-edit-outline mr-1"></i>{{ __('My documents') }}</a>
                    <a class="dropdown-item" href="{{ route('templates.index') }}"><i class="mdi mdi-content-save-outline mr-1"></i>{{ __('Templates') }}</a>
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item" type="submit"><i class="mdi mdi-power mr-1"></i>{{ __('Sign out') }}</button>
                    </form>
                </div>
            </li>
        @else
            <li class="ss-topbar-wide"><a href="{{ route('login') }}" class="ss-topbar-link">{{ __('Sign in') }}</a></li>
            <li class="ss-topbar-wide"><a href="{{ route('register') }}" class="btn btn-primary btn-sm ss-btn-signup">{{ __('Create free account') }}</a></li>
            <li class="ss-topbar-narrow"><a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm ss-btn-signup"><i class="mdi mdi-account-circle-outline"></i> {{ __('Sign in') }}</a></li>
        @endauth
    </ul>
</div>
