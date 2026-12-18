<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ locale_dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.setup.title') }} — {{ showroom_name() }}</title>
    <link rel="icon" type="image/png" href="{{ brand_asset_url('favicon') }}">
    <link rel="apple-touch-icon" href="{{ brand_asset_url('mark') }}">
    <meta name="theme-color" content="{{ $defaultColor }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @include('partials.theme-colors')
    @include('partials.theme-init')
</head>
<body>
    @php
        $selectedColor = old('showroom.primary_color', $defaultColor);
        if (! is_string($selectedColor) || ! preg_match('/^#[0-9a-fA-F]{6}$/', $selectedColor)) {
            $selectedColor = $defaultColor;
        }
        $palette = showroom_color_palette($selectedColor);
    @endphp

    <div class="setup-wrap">
        <div class="setup-card">
            <div class="setup-top">
                <div class="lang-switch" aria-label="{{ __('ui.common.language') }}">
                    @foreach (config('app.locales') as $code => $meta)
                        <a href="{{ route('language.switch', $code) }}"
                           class="{{ app()->getLocale() === $code ? 'active' : '' }}"
                           lang="{{ $code }}" hreflang="{{ $code }}">{{ $meta['name'] }}</a>
                    @endforeach
                </div>

                @include('partials.theme-toggle')
            </div>

            <div class="auth-brand">
                <img src="{{ brand_asset_url('dark') }}" alt="{{ showroom_name() }}" class="brand-lockup logo-dark">
                <img src="{{ brand_asset_url('light') }}" alt="{{ showroom_name() }}" class="brand-lockup logo-light">
            </div>

            <h1 class="setup-title">{{ __('ui.setup.heading') }}</h1>
            <p class="setup-lead">{{ __('ui.setup.subtitle') }}</p>

            @if ($errors->any())
                <div class="alert alert-error">
                    <strong>{{ __('ui.admin.errors_title') }}</strong>
                    <ul class="setup-errors">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('setup.store') }}">
                @csrf

                <section class="setup-section">
                    <h2>{{ __('ui.setup.account_heading') }}</h2>
                    <p class="muted">{{ __('ui.setup.account_desc') }}</p>

                    <div class="setup-grid">
                        <div class="field">
                            <label for="setup-admin-name">{{ __('ui.setup.admin_name') }} *</label>
                            <input type="text" id="setup-admin-name" name="admin[name]" class="input"
                                   value="{{ old('admin.name') }}" maxlength="120" autocomplete="name" required autofocus>
                        </div>

                        <div class="field">
                            <label for="setup-admin-email">{{ __('ui.setup.admin_email') }} *</label>
                            <input type="email" id="setup-admin-email" name="admin[email]" class="input"
                                   value="{{ old('admin.email') }}" dir="ltr" maxlength="160"
                                   autocomplete="email" autocapitalize="none" spellcheck="false" required>
                        </div>

                        <div class="field">
                            <label for="setup-admin-password">{{ __('ui.setup.admin_password') }} *</label>
                            <input type="password" id="setup-admin-password" name="admin[password]" class="input"
                                   dir="ltr" minlength="8" autocomplete="new-password" required>
                            <span class="muted text-sm">{{ __('ui.setup.admin_password_hint') }}</span>
                        </div>

                        <div class="field">
                            <label for="setup-admin-password-confirmation">{{ __('ui.setup.admin_password_confirmation') }} *</label>
                            <input type="password" id="setup-admin-password-confirmation" name="admin[password_confirmation]"
                                   class="input" dir="ltr" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                </section>

                <section class="setup-section">
                    <h2>{{ __('ui.setup.showroom_heading') }}</h2>
                    <p class="muted">{{ __('ui.setup.showroom_desc') }}</p>

                    <div class="setup-grid">
                        <div class="field">
                            <label for="setup-showroom-name">{{ __('ui.setup.showroom_name') }} *</label>
                            <input type="text" id="setup-showroom-name" name="showroom[name]" class="input"
                                   value="{{ old('showroom.name') }}" maxlength="80" required>
                            <span class="muted text-sm">{{ __('ui.setup.showroom_name_hint') }}</span>
                        </div>

                        <div class="field">
                            <label for="setup-showroom-tagline">{{ __('ui.setup.showroom_tagline') }}</label>
                            <input type="text" id="setup-showroom-tagline" name="showroom[tagline]" class="input"
                                   value="{{ old('showroom.tagline') }}" maxlength="120">
                            <span class="muted text-sm">{{ __('ui.setup.showroom_tagline_hint') }}</span>
                        </div>

                        <div class="field">
                            <label for="setup-showroom-locale">{{ __('ui.setup.default_locale') }} *</label>
                            <select id="setup-showroom-locale" name="showroom[locale]" class="input" required>
                                @foreach (config('app.locales') as $code => $meta)
                                    <option value="{{ $code }}" @selected(old('showroom.locale', $defaultLocale) === $code)>
                                        {{ $meta['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="muted text-sm">{{ __('ui.setup.default_locale_hint') }}</span>
                        </div>

                        <div class="field">
                            <label for="setup-showroom-color">{{ __('ui.setup.primary_color') }}</label>
                            <div class="setup-color-row">
                                <input type="color" id="setup-showroom-color" name="showroom[primary_color]"
                                       value="{{ $palette['primary'] }}" class="setup-color-input"
                                       data-setup-color data-hex-target="setup-color-hex">
                                <span class="setup-color-hex" id="setup-color-hex" dir="ltr">{{ $palette['primary'] }}</span>
                                <span class="setup-color-preview" aria-hidden="true">
                                    <span style="background: {{ $palette['light']['brand'] }};"></span>
                                    <span style="background: {{ $palette['light']['brand_dark'] }};"></span>
                                    <span style="background: {{ $palette['light']['gold_text'] }};"></span>
                                </span>
                            </div>
                            <span class="muted text-sm">{{ __('ui.setup.primary_color_hint') }}</span>
                        </div>
                    </div>
                </section>

                <section class="setup-section">
                    <h2>{{ __('ui.setup.contact_heading') }}</h2>
                    <p class="muted">{{ __('ui.setup.contact_desc') }}</p>

                    <div class="setup-grid">
                        <div class="field">
                            <label for="setup-showroom-phone">{{ __('ui.setup.phone') }} *</label>
                            <input type="text" id="setup-showroom-phone" name="showroom[phone]" class="input"
                                   value="{{ old('showroom.phone') }}" dir="ltr" placeholder="052-123-4567"
                                   autocomplete="tel" required>
                        </div>

                        <div class="field">
                            <label for="setup-showroom-email">{{ __('ui.setup.email') }} *</label>
                            <input type="email" id="setup-showroom-email" name="showroom[email]" class="input"
                                   value="{{ old('showroom.email') }}" dir="ltr" placeholder="info@example.com"
                                   maxlength="120" autocomplete="email" required>
                        </div>

                        <div class="field">
                            <label for="setup-showroom-city">{{ __('ui.setup.city') }} *</label>
                            <select id="setup-showroom-city" name="showroom[city]" class="input" required>
                                @foreach ($cities as $key => $names)
                                    <option value="{{ $key }}" @selected(old('showroom.city', showroom_city_key()) === $key)>
                                        {{ $names[app()->getLocale()] ?? $names['he'] ?? $key }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="setup-showroom-address">{{ __('ui.setup.address') }} *</label>
                            <input type="text" id="setup-showroom-address" name="showroom[address]" class="input"
                                   value="{{ old('showroom.address') }}" maxlength="200" required>
                        </div>
                    </div>

                    <p class="muted text-sm" style="margin-top: 10px;">{{ __('ui.setup.address_hint') }}</p>
                </section>

                <section class="setup-section">
                    <h2>{{ __('ui.setup.tax_heading') }}</h2>
                    <p class="muted">{{ __('ui.setup.tax_desc') }}</p>

                    <div class="setup-grid">
                        <div class="field">
                            <label for="setup-business-type">{{ __('ui.setup.business_type') }} *</label>
                            <select id="setup-business-type" name="showroom[business_type]" class="input" required>
                                @foreach (['licensed', 'company', 'exempt'] as $type)
                                    <option value="{{ $type }}" @selected(old('showroom.business_type', 'licensed') === $type)>
                                        {{ __('ui.tax.business_types.'.$type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="setup-business-number">{{ __('ui.setup.business_number') }} *</label>
                            <input type="text" id="setup-business-number" name="showroom[business_number]" class="input"
                                   value="{{ old('showroom.business_number') }}" dir="ltr" inputmode="numeric"
                                   placeholder="000000000" maxlength="12" required>
                            <span class="muted text-sm">{{ __('ui.setup.business_number_hint') }}</span>
                        </div>
                    </div>
                </section>

                <button type="submit" class="btn btn-gold btn-block" style="margin-top: 22px;">
                    {{ __('ui.setup.submit') }}
                </button>
            </form>
        </div>
    </div>

    @include('partials.theme-script')
    <script>
        (function () {
            const input = document.querySelector('[data-setup-color]');
            const target = document.getElementById(input ? input.getAttribute('data-hex-target') : '');

            if (input && target) {
                input.addEventListener('input', function () {
                    target.textContent = input.value.toLowerCase();
                });
            }
        })();
    </script>
</body>
</html>
