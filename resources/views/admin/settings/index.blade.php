@extends('layouts.admin')

@section('title', __('ui.admin.settings.title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.admin.settings.heading') }}</h1>
        <p>{{ __('ui.admin.settings.subtitle') }}</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">{{ __('ui.common.back') }}</a>
</div>

<form method="POST" action="{{ route('admin.settings.identity') }}" class="panel">
    @csrf
    @method('PUT')

    <h2>{{ __('ui.admin.settings.identity_heading') }}</h2>
    <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.identity_desc') }}</p>

    <div class="form-grid">
        <div class="field">
            <label for="identity-name">{{ __('ui.admin.settings.identity_name') }}</label>
            <input type="text" id="identity-name" name="identity[name]" class="input"
                   value="{{ old('identity.name', $identity['name']) }}" maxlength="80">
            <span class="muted text-sm">{{ __('ui.admin.settings.identity_name_hint') }}</span>
        </div>

        <div class="field">
            <label for="identity-tagline">{{ __('ui.admin.settings.identity_tagline') }}</label>
            <input type="text" id="identity-tagline" name="identity[tagline]" class="input"
                   value="{{ old('identity.tagline', $identity['tagline']) }}" maxlength="120">
            <span class="muted text-sm">{{ __('ui.admin.settings.identity_tagline_hint') }}</span>
        </div>

        <div class="field">
            <label for="identity-locale">{{ __('ui.admin.settings.identity_locale') }}</label>
            <select id="identity-locale" name="identity[locale]" class="input">
                @foreach (config('app.locales') as $code => $meta)
                    <option value="{{ $code }}" @selected(old('identity.locale', $identity['locale']) === $code)>
                        {{ $meta['name'] }}
                    </option>
                @endforeach
            </select>
            <span class="muted text-sm">{{ __('ui.admin.settings.identity_locale_hint') }}</span>
        </div>

        @foreach (config('app.available_locales') as $locale)
            <div class="field" style="grid-column: 1 / -1;">
                <label for="identity-about-{{ $locale }}">
                    {{ __('ui.admin.settings.identity_about_locale', ['language' => config("app.locales.{$locale}.name", $locale)]) }}
                </label>
                <textarea id="identity-about-{{ $locale }}" name="identity[about][{{ $locale }}]" class="input"
                          rows="3" dir="{{ locale_dir($locale) }}" maxlength="3000">{{ old('identity.about.'.$locale, $identity['about'][$locale] ?? '') }}</textarea>
            </div>
        @endforeach
    </div>

    <p class="muted text-sm" style="margin-top: 14px;">{{ __('ui.admin.settings.identity_about_hint') }}</p>

    <div class="flex-between" style="margin-top: 18px;">
        <p class="muted text-sm" style="margin: 0;">{{ __('ui.admin.settings.identity_hint') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.identity_save') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.update') }}" class="panel" style="margin-top: 20px;">
    @csrf
    @method('PUT')

    <h2>{{ __('ui.admin.settings.contact_heading') }}</h2>
    <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.contact_desc') }}</p>

    <div class="form-grid">
        <div class="field">
            <label for="showroom-phone">{{ __('ui.admin.settings.phone') }}</label>
            <input type="text" id="showroom-phone" name="showroom[phone]" class="input"
                   value="{{ old('showroom.phone', $contact['phone']) }}" dir="ltr" required>
        </div>

        <div class="field">
            <label for="showroom-email">{{ __('ui.admin.settings.email') }}</label>
            <input type="email" id="showroom-email" name="showroom[email]" class="input"
                   value="{{ old('showroom.email', $contact['email']) }}" dir="ltr" required>
        </div>

        <div class="field">
            <label for="showroom-city">{{ __('ui.admin.settings.city') }}</label>
            <select id="showroom-city" name="showroom[city]" class="input" required>
                @foreach ($cities as $key => $names)
                    <option value="{{ $key }}" @selected(old('showroom.city', $contact['city']) === $key)>
                        {{ $names[app()->getLocale()] ?? $names['he'] ?? $key }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="showroom-address">{{ __('ui.admin.settings.address') }}</label>
            <input type="text" id="showroom-address" name="showroom[address]" class="input"
                   value="{{ old('showroom.address', $contact['address']) }}" required>
        </div>

        <p class="muted text-sm" style="grid-column: 1 / -1; margin: 0;">
            {{ __('ui.admin.settings.address_hint') }}
        </p>
    </div>

    <hr style="border: 0; border-top: 1px solid var(--line); margin: 26px 0;">

    <h2>{{ __('ui.admin.settings.working_hours_heading') }}</h2>
    <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.working_hours_desc') }}</p>

    <div class="days-grid">
        @foreach ($dayNames as $index => $name)
            @php
                $hours = $schedule[$index] ?? null;
                $isClosed = (bool) old("working_hours.{$index}.closed", $hours === null);
                $openValue = old("working_hours.{$index}.open", $hours['open'] ?? '09:00');
                $closeValue = old("working_hours.{$index}.close", $hours['close'] ?? '19:00');
            @endphp
            <div class="day-row">
                <div class="day-label">
                    <strong>{{ $name }}</strong>
                </div>
                <div class="day-times">
                    <label class="checkbox-inline">
                        <input type="checkbox" name="working_hours[{{ $index }}][closed]" value="1" @checked($isClosed)>
                        {{ __('ui.admin.settings.closed') }}
                    </label>
                    <div class="time-inputs" @if ($isClosed) style="display: none;" @endif>
                        <div class="time-pair">
                            <label>{{ __('ui.admin.settings.open') }}</label>
                            <input type="time" name="working_hours[{{ $index }}][open]" class="input input-sm" value="{{ $openValue }}">
                        </div>
                        <div class="time-pair">
                            <label>{{ __('ui.admin.settings.close') }}</label>
                            <input type="time" name="working_hours[{{ $index }}][close]" class="input input-sm" value="{{ $closeValue }}">
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex-between" style="margin-top: 22px;">
        <p class="muted text-sm" style="margin: 0;">{{ __('ui.admin.settings.hint') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.save') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.logos') }}" enctype="multipart/form-data" class="panel" style="margin-top: 20px;">
    @csrf
    @method('PUT')

    <h2>{{ __('ui.admin.settings.logos_heading') }}</h2>
    <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.logos_desc') }}</p>

    @php
        $logoFields = [
            'logo_dark' => [
                'variant' => 'dark',
                'label' => __('ui.admin.settings.logo_dark'),
                'hint' => __('ui.admin.settings.logo_dark_hint'),
                'preview' => 'light',
            ],
            'logo_light' => [
                'variant' => 'light',
                'label' => __('ui.admin.settings.logo_light'),
                'hint' => __('ui.admin.settings.logo_light_hint'),
                'preview' => 'dark',
            ],
            'mark' => [
                'variant' => 'mark',
                'label' => __('ui.admin.settings.logo_mark'),
                'hint' => __('ui.admin.settings.logo_mark_hint'),
                'preview' => 'light',
            ],
            'favicon' => [
                'variant' => 'favicon',
                'label' => __('ui.admin.settings.logo_favicon'),
                'hint' => __('ui.admin.settings.logo_favicon_hint'),
                'preview' => 'light',
            ],
        ];
    @endphp

    <div class="logo-grid">
        @foreach ($logoFields as $field => $logo)
            <div class="logo-card">
                <div>
                    <strong>{{ $logo['label'] }}</strong>
                    <p class="muted text-sm" style="margin-top: 4px;">{{ $logo['hint'] }}</p>
                </div>

                <div class="logo-preview logo-preview--{{ $logo['preview'] }}">
                    <img src="{{ brand_asset_url($logo['variant']) }}" alt="{{ $logo['label'] }}">
                </div>

                <div class="field" style="margin: 0;">
                    <label for="brand-{{ $field }}">{{ __('ui.admin.settings.logo_choose') }}</label>
                    <input type="file" id="brand-{{ $field }}" name="brand[{{ $field }}]" class="input"
                           accept="image/png,image/jpeg,image/webp">
                </div>

                <label class="checkbox-inline">
                    <input type="checkbox" name="brand[reset_{{ $field }}]" value="1" @checked(old('brand.reset_'.$field))>
                    {{ __('ui.admin.settings.logo_reset') }}
                </label>
            </div>
        @endforeach
    </div>

    <p class="muted text-sm" style="margin-top: 14px;">{{ __('ui.admin.settings.logo_formats') }}</p>

    <div class="flex-between" style="margin-top: 18px;">
        <p class="muted text-sm" style="margin: 0;">{{ __('ui.admin.settings.logo_hint') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.logos_save') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.colors') }}" class="panel" style="margin-top: 20px;">
    @csrf
    @method('PUT')

    @php
        $previewColor = old('colors.primary', $colors['primary']);
        $palette = showroom_color_palette($previewColor);
        $swatches = [
            ['label' => __('ui.admin.settings.color_swatch_brand'), 'value' => $palette['light']['brand']],
            ['label' => __('ui.admin.settings.color_swatch_dark'), 'value' => $palette['light']['brand_dark']],
            ['label' => __('ui.admin.settings.color_swatch_soft'), 'value' => $palette['light']['brand_soft']],
            ['label' => __('ui.admin.settings.color_swatch_text'), 'value' => $palette['light']['gold_text']],
            ['label' => __('ui.admin.settings.color_swatch_light'), 'value' => $palette['light']['gold_light']],
        ];
    @endphp

    <h2>{{ __('ui.admin.settings.colors_heading') }}</h2>
    <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.colors_desc') }}</p>

    <div class="form-grid">
        <div class="field">
            <label for="colors-primary">{{ __('ui.admin.settings.colors_primary') }}</label>
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <input type="color" id="colors-primary" name="colors[primary]"
                       value="{{ $palette['primary'] }}"
                       style="width: 64px; height: 46px; padding: 3px; border: 1px solid var(--line-strong); border-radius: var(--radius-xs); background: var(--surface); cursor: pointer;">
                <span class="muted text-sm" dir="ltr">{{ $palette['primary'] }}</span>
            </div>
            <span class="muted text-sm">{{ __('ui.admin.settings.colors_primary_hint') }}</span>
        </div>

        <div class="field">
            <label>{{ __('ui.admin.settings.colors_preview') }}</label>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                @foreach ($swatches as $swatch)
                    <div style="display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 56px;">
                        <span style="display: block; width: 44px; height: 32px; border-radius: var(--radius-xs); border: 1px solid var(--line-strong); background: {{ $swatch['value'] }};"></span>
                        <span class="muted" style="font-size: 10px; text-align: center;">{{ $swatch['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <label class="checkbox-inline" style="margin-top: 16px;">
        <input type="checkbox" name="colors[reset]" value="1" @checked(old('colors.reset'))>
        {{ __('ui.admin.settings.colors_reset') }}
    </label>

    <div class="flex-between" style="margin-top: 18px;">
        <p class="muted text-sm" style="margin: 0;">{{ __('ui.admin.settings.colors_hint') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.colors_save') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.social') }}" class="panel" style="margin-top: 20px;">
    @csrf
    @method('PUT')

    <h2>{{ __('ui.admin.settings.social_heading') }}</h2>
    <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.social_desc') }}</p>

    <div class="form-grid">
        @foreach (['instagram', 'facebook', 'tiktok'] as $network)
            <div class="field">
                <label for="social-{{ $network }}">{{ __('ui.admin.settings.social_'.$network) }}</label>
                <div class="social-input">
                    <span class="social-input-icon">
                        @include('partials.social-icon', ['network' => $network])
                    </span>
                    <input type="text" id="social-{{ $network }}" name="social[{{ $network }}]" class="input"
                           value="{{ old('social.'.$network, $social[$network] ?? '') }}" dir="ltr"
                           placeholder="{{ __('ui.admin.settings.social_placeholder') }}">
                </div>
                @error('social.'.$network)
                    <span class="error">{{ $message }}</span>
                @enderror
            </div>
        @endforeach
    </div>

    @if (social_links() !== [])
        <div style="margin-top: 18px;">
            <strong>{{ __('ui.admin.settings.social_preview') }}</strong>
            @include('partials.social-links', ['class' => 'social-links--preview'])
        </div>
    @endif

    <div class="flex-between" style="margin-top: 18px;">
        <p class="muted text-sm" style="margin: 0;">{{ __('ui.admin.settings.social_hint') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.social_save') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.tax') }}" class="panel" style="margin-top: 20px;">
    @csrf
    @method('PUT')

    <div class="flex-between" style="align-items: flex-start; gap: 12px; flex-wrap: wrap;">
        <div>
            <h2 style="margin-bottom: 6px;">{{ __('ui.admin.settings.tax_heading') }}</h2>
            <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.settings.tax_desc') }}</p>
        </div>
        <span class="badge {{ $tax['ready'] ? 'badge-green' : 'badge-red' }}">
            {{ $tax['ready'] ? __('ui.admin.settings.tax_ready_badge') : __('ui.admin.settings.tax_missing_badge') }}
        </span>
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="tax-business-type">{{ __('ui.admin.settings.tax_business_type') }} *</label>
            <select id="tax-business-type" name="tax[business_type]" class="input" required>
                @foreach (['licensed', 'company', 'exempt'] as $type)
                    <option value="{{ $type }}" @selected(old('tax.business_type', $tax['business_type']) === $type)>
                        {{ __('ui.tax.business_types.'.$type) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="tax-business-number">{{ __('ui.admin.settings.tax_business_number') }} *</label>
            <input type="text" id="tax-business-number" name="tax[business_number]" class="input" dir="ltr"
                   inputmode="numeric" value="{{ old('tax.business_number', $tax['business_number']) }}"
                   placeholder="000000000" maxlength="12" required>
            <span class="muted text-sm">{{ __('ui.admin.settings.tax_business_number_hint') }}</span>
        </div>

        <div class="field">
            <label for="tax-vat-rate">{{ __('ui.admin.settings.tax_vat_rate') }} *</label>
            <input type="text" id="tax-vat-rate" name="tax[vat_rate]" class="input number-input" inputmode="decimal"
                   value="{{ old('tax.vat_rate', rtrim(rtrim(number_format((float) $tax['vat_rate'], 2, '.', ''), '0'), '.')) }}"
                   data-money required>
            <span class="muted text-sm">{{ __('ui.admin.settings.tax_vat_rate_hint') }}</span>
        </div>

        <div class="field">
            <label for="tax-allocation-threshold">{{ __('ui.admin.settings.tax_allocation_threshold') }} *</label>
            <input type="text" id="tax-allocation-threshold" name="tax[allocation_threshold]" class="input number-input"
                   inputmode="numeric" value="{{ old('tax.allocation_threshold', (int) $tax['allocation_threshold']) }}"
                   data-money required>
            <span class="muted text-sm">{{ __('ui.admin.settings.tax_allocation_threshold_hint') }}</span>
        </div>
    </div>

    <div class="flex-between" style="margin-top: 18px; gap: 12px; flex-wrap: wrap;">
        <p class="muted text-sm" style="margin: 0; max-width: 640px;">{{ __('ui.admin.settings.tax_notice') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.tax_save') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.test-email') }}" class="panel" style="margin-top: 20px;">
    @csrf

    <h2>{{ __('ui.admin.settings.test_email_heading') }}</h2>
    <p class="muted" style="margin-bottom: 10px;">{{ __('ui.admin.settings.test_email_desc') }}</p>
    <p class="muted text-sm" style="margin-bottom: 16px;">
        {{ __('ui.admin.settings.test_email_current', [
            'mailer' => config('mail.default'),
            'from' => config('mail.from.address'),
        ]) }}
    </p>

    @if (config('mail.default') === 'log')
        <p class="text-sm" style="margin-bottom: 16px; color: var(--red);">
            {{ __('ui.admin.settings.test_email_log_mode') }}
        </p>
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="test-email">{{ __('ui.admin.settings.test_email_to') }}</label>
            <input type="email" id="test-email" name="email" class="input" dir="ltr"
                   value="{{ old('email', $contact['email']) }}" required>
        </div>
    </div>

    <div class="flex-between" style="margin-top: 18px;">
        <p class="muted text-sm" style="margin: 0;">{{ __('ui.admin.settings.test_email_hint') }}</p>
        <button type="submit" class="btn btn-gold">{{ __('ui.admin.settings.test_email_button') }}</button>
    </div>
</form>

@push('scripts')
<script>
document.querySelectorAll('.day-row').forEach(function (row) {
    var checkbox = row.querySelector('input[type="checkbox"]');
    var times = row.querySelector('.time-inputs');

    if (! checkbox || ! times) {
        return;
    }

    function sync() {
        times.style.display = checkbox.checked ? 'none' : 'flex';
        times.querySelectorAll('input').forEach(function (input) {
            input.disabled = checkbox.checked;
        });
    }

    checkbox.addEventListener('change', sync);
    sync();
});
</script>
@endpush
@endsection
