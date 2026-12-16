<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ locale_dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.auth.title') }} — {{ showroom_name() }}</title>
    <link rel="icon" type="image/png" href="{{ brand_asset_url('favicon') }}">
    <link rel="apple-touch-icon" href="{{ brand_asset_url('mark') }}">
    <meta name="theme-color" content="{{ showroom_primary_color() }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @include('partials.theme-colors')
    @include('partials.theme-init')
</head>
<body>
    <div class="auth-wrap">
        <div class="auth-card">
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin-bottom: 14px;">
                @include('partials.theme-toggle')

                <div class="lang-switch" aria-label="{{ __('ui.common.language') }}">
                    @foreach (config('app.locales') as $code => $meta)
                        <a href="{{ route('language.switch', $code) }}"
                           class="{{ app()->getLocale() === $code ? 'active' : '' }}"
                           lang="{{ $code }}" hreflang="{{ $code }}">{{ $meta['name'] }}</a>
                    @endforeach
                </div>
            </div>

            <div class="auth-brand">
                <img src="{{ brand_asset_url('dark') }}" alt="{{ showroom_name() }}" class="brand-lockup logo-dark">
                <img src="{{ brand_asset_url('light') }}" alt="{{ showroom_name() }}" class="brand-lockup logo-light">
            </div>

            <h1>{{ __('ui.auth.heading') }}</h1>
            <p>{{ __('ui.auth.subtitle') }}</p>

            @if (session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="field">
                    <label>{{ __('ui.auth.email') }}</label>
                    <input type="text" name="email" class="input" value="{{ old('email') }}"
                           placeholder="name@example.com" autocomplete="username"
                           autocapitalize="none" spellcheck="false" required autofocus>
                    <p class="muted text-sm" style="margin-top: 6px;">{{ __('ui.auth.login_hint') }}</p>
                </div>

                <div class="field">
                    <label>{{ __('ui.auth.password') }}</label>
                    <input type="password" name="password" class="input" autocomplete="current-password" required>
                </div>

                <div class="field">
                    <label class="checkbox-inline">
                        <input type="hidden" name="remember" value="0">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember', '1') === '1')>
                        <span>{{ __('ui.auth.remember') }}</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-gold btn-block" style="margin-top: 8px;">{{ __('ui.auth.login') }}</button>
            </form>

            <p style="margin-top: 20px; font-size: 12px; text-align: center;">
                <a href="{{ route('home') }}"><span dir="ltr" aria-hidden="true">{{ locale_dir() === 'rtl' ? '→' : '←' }}</span> {{ __('ui.auth.back') }}</a>
            </p>
        </div>
    </div>
    @include('partials.theme-script')
</body>
</html>
