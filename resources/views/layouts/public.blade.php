<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ locale_dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ui.home.meta', ['name' => showroom_name(), 'city' => showroom_city_name()]))</title>
    <link rel="icon" type="image/png" href="{{ brand_asset_url('favicon') }}">
    <link rel="apple-touch-icon" href="{{ brand_asset_url('mark') }}">
    <meta name="theme-color" content="{{ showroom_primary_color() }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @include('partials.theme-colors')
    @include('partials.theme-init')
    @include('partials.accessibility-init')
</head>
<body class="@yield('body_class')">
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand" aria-label="{{ showroom_name() }}">
                <img src="{{ brand_asset_url('dark') }}" alt="{{ showroom_name() }}" class="brand-lockup-full logo-dark">
                <img src="{{ brand_asset_url('light') }}" alt="{{ showroom_name() }}" class="brand-lockup-full logo-light">
            </a>

            <nav class="nav">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{{ __('ui.nav.home') }}</a>
                <a href="{{ route('home') }}#cars">{{ __('ui.nav.browse') }}</a>
                <a href="{{ route('finance') }}" class="{{ request()->routeIs('finance') ? 'active' : '' }}">{{ __('ui.nav.finance') }}</a>
                <a href="{{ route('home') }}#about" data-about-open aria-haspopup="dialog">{{ __('ui.nav.about') }}</a>
                <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener">{{ __('ui.nav.contact') }}</a>
            </nav>

            <div class="header-actions">
                <a href="{{ phone_href(showroom_contact('phone')) }}" class="header-phone"
                   aria-label="{{ __('ui.nav.call_us') }} {{ showroom_contact('phone') }}"
                   title="{{ showroom_contact('phone') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 3h2.3l1.4 4.2-1.9 1.5a14.7 14.7 0 0 0 6.9 6.9l1.5-1.9L21 15.1v2.3a2.6 2.6 0 0 1-2.8 2.6A17.6 17.6 0 0 1 4 5.8 2.6 2.6 0 0 1 6.6 3Z"/></svg>
                    {{ __('ui.nav.call_us') }}
                </a>

                @include('partials.theme-toggle')

                <div class="lang-switch" aria-label="{{ __('ui.common.language') }}">
                    @foreach (config('app.locales') as $code => $meta)
                        <a href="{{ route('language.switch', $code) }}"
                           class="{{ app()->getLocale() === $code ? 'active' : '' }}"
                           lang="{{ $code }}" hreflang="{{ $code }}">{{ $meta['name'] }}</a>
                    @endforeach
                </div>

                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm">
                        {{ __('ui.nav.dashboard') }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('success'))
        <div class="container" style="padding-top: 18px;">
            <div class="alert alert-success">{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="container" style="padding-top: 18px;">
            <div class="alert alert-error">{{ session('error') }}</div>
        </div>
    @endif

    @yield('content')

    <footer class="site-footer" id="contact">
        <div class="container footer-inner">
            <div class="footer-brand">
                <a href="{{ route('home') }}" class="footer-brand-link">
                    <img src="{{ brand_asset_url('light') }}" alt="{{ showroom_name() }}" class="brand-lockup">
                </a>
                @include('partials.social-links')
                <p>{{ __('ui.footer.about') }}</p>
            </div>

            <div>
                <strong class="footer-title">{{ __('ui.footer.contact') }}</strong>
                <p>
                    <a href="{{ google_maps_url() }}" target="_blank" rel="noopener" class="footer-address">{{ showroom_full_address() }}</a>
                </p>
                <p><a href="{{ phone_href(showroom_contact('phone')) }}" dir="ltr">{{ showroom_contact('phone') }}</a></p>
                <p><a href="{{ gmail_compose_href(showroom_contact('email')) }}" target="_blank" rel="noopener">{{ showroom_contact('email') }}</a></p>
            </div>

            <div>
                <strong class="footer-title">{{ __('ui.nav.browse') }}</strong>
                <p><a href="{{ route('home') }}#cars">{{ __('ui.nav.browse') }}</a></p>
                <p><a href="{{ route('finance') }}">{{ __('ui.nav.finance') }}</a></p>
                <p><a href="{{ route('home') }}#about" data-about-open aria-haspopup="dialog">{{ __('ui.nav.about') }}</a></p>
                <p><a href="{{ route('accessibility') }}">{{ __('ui.footer.accessibility') }}</a></p>
                <p><a href="{{ whatsapp_url() }}" target="_blank" rel="noopener">{{ __('ui.nav.contact') }}</a></p>
            </div>

            <div>
                <strong class="footer-title">{{ __('ui.footer.hours') }}</strong>
                @foreach (working_schedule_lines() as $line)
                    <p>
                        {{ $line['days'] }}:
                        <span @if (! $line['closed']) dir="ltr" @endif>{{ $line['hours'] }}</span>
                    </p>
                @endforeach
            </div>
        </div>

        <div class="container footer-bottom">
            <span class="footer-copyright">© {{ date('Y') }} {{ showroom_name() }}. {{ __('ui.footer.rights') }}</span>
            <div class="footer-legal-links">
                <a href="{{ route('legal.privacy') }}">{{ __('ui.footer.privacy') }}</a>
                <a href="{{ route('legal.terms') }}">{{ __('ui.footer.terms') }}</a>
                <a href="{{ route('accessibility') }}">{{ __('ui.footer.accessibility') }}</a>
                <a href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}" class="footer-admin-link">
                    @unless (auth()->check())
                        <svg class="footer-lock" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    @endunless
                    {{ auth()->check() ? __('ui.nav.dashboard') : __('ui.nav.admin') }}
                </a>
            </div>
        </div>
    </footer>
    @include('partials.about-modal')
    @include('partials.accessibility-widget')
    @include('partials.advisor-widget')
    @include('partials.theme-script')
    @stack('scripts')
</body>
</html>
