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
                <p class="footer-about">{{ __('ui.footer.about') }}</p>
                @include('partials.social-links')
            </div>

            <nav class="footer-col" aria-label="{{ __('ui.footer.links') }}">
                <strong class="footer-title">{{ __('ui.footer.links') }}</strong>
                <a href="{{ route('home') }}">{{ __('ui.nav.home') }}</a>
                <a href="{{ route('home') }}#cars">{{ __('ui.footer.all_cars') }}</a>
                <a href="{{ route('finance') }}">{{ __('ui.nav.finance') }}</a>
                <a href="{{ route('home') }}#about" data-about-open aria-haspopup="dialog">{{ __('ui.nav.about') }}</a>
                <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener">{{ __('ui.nav.contact') }}</a>
            </nav>

            <nav class="footer-col footer-categories" aria-label="{{ __('ui.footer.car_categories') }}">
                <strong class="footer-title">{{ __('ui.footer.car_categories') }}</strong>
                @foreach (footer_car_categories() as $bodyType)
                    <a href="{{ route('home', ['body_type' => $bodyType]) }}#cars">{{ __('ui.enums.body.'.$bodyType) }}</a>
                @endforeach
            </nav>

            <div class="footer-col footer-contact">
                <strong class="footer-title">{{ __('ui.footer.contact') }}</strong>

                <p class="footer-contact-line">
                    <a href="{{ phone_href(showroom_contact('phone')) }}" class="footer-contact-link" dir="ltr">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 3h2.3l1.4 4.2-1.9 1.5a14.7 14.7 0 0 0 6.9 6.9l1.5-1.9L21 15.1v2.3a2.6 2.6 0 0 1-2.8 2.6A17.6 17.6 0 0 1 4 5.8 2.6 2.6 0 0 1 6.6 3Z"/></svg>
                        {{ showroom_contact('phone') }}
                    </a>
                </p>
                <p class="footer-contact-line">
                    <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener" class="footer-contact-link">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.6a8.5 8.5 0 0 1-12.6 7.4L4 20l1.1-3.8a8.5 8.5 0 1 1 15.4-4.6Z"/><path d="M9.2 8.6c.2-.5.5-.5.8-.5h.4c.2 0 .4 0 .5.4l.7 1.7c.1.2 0 .4-.1.6l-.5.6c-.1.2-.2.4 0 .7.5.9 1.3 1.6 2.2 2.1.3.1.5.1.7-.1l.6-.7c.2-.2.4-.2.6-.1l1.6.8c.3.1.4.3.4.5 0 .6-.3 1.2-.8 1.5-.5.3-1.2.4-1.9.2-2.4-.5-4.7-2.7-5.3-4.9-.2-.8-.1-1.9.1-2.3Z"/></svg>
                        {{ __('ui.footer.whatsapp') }}
                    </a>
                </p>
                <p class="footer-contact-line">
                    <a href="{{ google_maps_url() }}" target="_blank" rel="noopener" class="footer-contact-link">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        {{ showroom_full_address() }}
                    </a>
                </p>
                <p class="footer-contact-line">
                    <a href="{{ gmail_compose_href(showroom_contact('email')) }}" target="_blank" rel="noopener" class="footer-contact-link">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        {{ showroom_contact('email') }}
                    </a>
                </p>

                <div class="footer-hours">
                    <strong class="footer-title footer-hours-title">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        {{ __('ui.footer.hours') }}
                    </strong>
                    <div class="footer-hours-list">
                        @foreach (working_schedule_lines() as $line)
                            <p>
                                <span>{{ $line['days'] }}</span>
                                <span @if (! $line['closed']) dir="ltr" @endif>{{ $line['hours'] }}</span>
                            </p>
                        @endforeach
                    </div>
                </div>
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
