<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Rules\BusinessNumber;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SettingController extends Controller
{
    public function index()
    {
        $schedule = working_schedule();
        $dayNames = __('ui.days');
        $contact = [
            'phone' => format_phone(showroom_contact('phone')),
            'city' => showroom_city_key(),
            'address' => showroom_contact('address'),
            'email' => showroom_contact('email'),
        ];

        $cities = config('showroom.cities', []);

        $social = [];

        foreach (array_keys(social_networks()) as $network) {
            $social[$network] = (string) Setting::get("social.{$network}", '');
        }

        $identity = [
            'name' => showroom_name(),
            'tagline' => showroom_tagline(),
            'locale' => showroom_default_locale(),
            'about' => [],
        ];

        foreach (config('app.available_locales', []) as $locale) {
            $identity['about'][$locale] = showroom_about_lines($locale);
        }

        $colors = [
            'primary' => showroom_primary_color(),
            'is_custom' => showroom_has_custom_color(),
        ];

        $tax = [
            'business_type' => showroom_business_type(),
            'business_number' => showroom_business_number(),
            'vat_rate' => showroom_vat_rate(),
            'allocation_threshold' => showroom_allocation_threshold(),
            'ready' => showroom_tax_ready(),
        ];

        return view('admin.settings.index', compact('schedule', 'dayNames', 'contact', 'cities', 'social', 'identity', 'colors', 'tax'));
    }

    /**
     * Save the showroom's tax identity and VAT settings. These values are
     * printed on every legal document and gate tax-invoice issuance.
     */
    public function updateTax(Request $request)
    {
        $request->merge([
            'tax' => array_merge((array) $request->input('tax', []), [
                'business_number' => preg_replace(
                    '/\D+/',
                    '',
                    to_western_digits((string) $request->input('tax.business_number', ''))
                ),
                'vat_rate' => parse_number($request->input('tax.vat_rate')),
                'allocation_threshold' => parse_number($request->input('tax.allocation_threshold')),
            ]),
        ]);

        $data = $request->validate([
            'tax' => ['required', 'array'],
            'tax.business_type' => ['required', Rule::in(['licensed', 'company', 'exempt'])],
            'tax.business_number' => ['required', 'string', new BusinessNumber],
            'tax.vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax.allocation_threshold' => ['required', 'numeric', 'min:0'],
        ], [
            'tax.business_type.required' => __('ui.validation.business_type_required'),
            'tax.business_number.required' => __('ui.validation.business_number_required'),
            'tax.business_number.business_number' => __('ui.validation.business_number'),
        ]);

        $before = [
            'business_type' => showroom_business_type(),
            'business_number' => showroom_business_number(),
            'vat_rate' => showroom_vat_rate(),
            'allocation_threshold' => showroom_allocation_threshold(),
        ];

        $after = [
            'business_type' => $data['tax']['business_type'],
            'business_number' => (string) $data['tax']['business_number'],
            'vat_rate' => (float) $data['tax']['vat_rate'],
            'allocation_threshold' => (float) $data['tax']['allocation_threshold'],
        ];

        Setting::put('tax.business_type', $after['business_type']);
        Setting::put('tax.business_number', $after['business_number']);
        Setting::put('tax.vat_rate', (string) $after['vat_rate']);
        Setting::put('tax.allocation_threshold', (string) $after['allocation_threshold']);

        ActivityLogger::log(
            'UPDATE',
            'settings',
            'tax',
            $before,
            $after,
            'ui.activity.descriptions.tax_updated',
        );

        return redirect()
            ->route('admin.settings.index')
            ->with('success', __('ui.flash.tax_saved'));
    }

    /**
     * Save the showroom identity: the single display name, optional tagline
     * and the "About us" text for each language. Empty fields fall back to
     * the bundled defaults.
     */
    public function updateIdentity(Request $request)
    {
        $validated = $request->validate([
            'identity' => ['nullable', 'array'],
            'identity.name' => ['nullable', 'string', 'max:80'],
            'identity.tagline' => ['nullable', 'string', 'max:120'],
            'identity.locale' => ['nullable', Rule::in(config('app.available_locales', []))],
            'identity.about' => ['nullable', 'array'],
            'identity.about.he' => ['nullable', 'string', 'max:3000'],
            'identity.about.ar' => ['nullable', 'string', 'max:3000'],
        ]);

        $identity = $validated['identity'] ?? [];

        $values = [
            'name' => trim((string) ($identity['name'] ?? '')),
            'tagline' => trim((string) ($identity['tagline'] ?? '')),
            'about_he' => trim((string) ($identity['about']['he'] ?? '')),
            'about_ar' => trim((string) ($identity['about']['ar'] ?? '')),
        ];

        $keys = [
            'name' => 'showroom.name',
            'tagline' => 'showroom.tagline',
            'about_he' => 'showroom.about.he',
            'about_ar' => 'showroom.about.ar',
        ];

        $oldValues = [];
        $newValues = [];

        foreach ($keys as $field => $key) {
            $current = Setting::get($key);
            $value = $values[$field];

            if ($value === '') {
                if ($current !== null) {
                    Setting::query()->whereKey($key)->delete();
                    $oldValues[$field] = $current;
                    $newValues[$field] = null;
                }

                continue;
            }

            if ($current === $value) {
                continue;
            }

            Setting::put($key, $value);
            $oldValues[$field] = $current;
            $newValues[$field] = $value;
        }

        $locale = $identity['locale'] ?? null;

        if (is_string($locale) && in_array($locale, config('app.available_locales', []), true)) {
            $currentLocale = Setting::get('showroom.default_locale');

            if ($currentLocale !== $locale) {
                Setting::put('showroom.default_locale', $locale);
                $oldValues['locale'] = $currentLocale;
                $newValues['locale'] = $locale;
            }
        }

        if ($newValues !== []) {
            ActivityLogger::log(
                'UPDATE',
                'settings',
                'identity',
                $oldValues,
                $newValues,
                'ui.activity.descriptions.identity_updated',
            );
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', __('ui.flash.identity_saved'));
    }

    /**
     * Save the single accent color. All light and dark shades are derived
     * from it automatically; clearing the field or ticking the reset box
     * restores the bundled gold palette.
     */
    public function updateColors(Request $request)
    {
        $validated = $request->validate([
            'colors' => ['required', 'array'],
            'colors.primary' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors.reset' => ['nullable', 'boolean'],
        ]);

        $current = Setting::get('showroom.primary_color');
        $reset = (bool) ($validated['colors']['reset'] ?? false);
        $primary = strtolower(trim((string) ($validated['colors']['primary'] ?? '')));

        if ($reset || $primary === '' || $primary === showroom_default_primary_color()) {
            if ($current !== null) {
                Setting::query()->whereKey('showroom.primary_color')->delete();
                ActivityLogger::log(
                    'UPDATE',
                    'settings',
                    'colors',
                    ['primary' => $current],
                    ['primary' => null],
                    'ui.activity.descriptions.colors_updated',
                );
            }

            return redirect()
                ->route('admin.settings.index')
                ->with('success', __('ui.flash.colors_saved'));
        }

        if ($current !== $primary) {
            Setting::put('showroom.primary_color', $primary);
            ActivityLogger::log(
                'UPDATE',
                'settings',
                'colors',
                ['primary' => $current],
                ['primary' => $primary],
                'ui.activity.descriptions.colors_updated',
            );
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', __('ui.flash.colors_saved'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'showroom' => ['required', 'array'],
            'showroom.phone' => ['required', 'string', new IsraeliPhone],
            'showroom.city' => ['required', Rule::in(array_keys(config('showroom.cities', [])))],
            'showroom.address' => ['required', 'string', 'max:200'],
            'showroom.email' => ['required', 'email', 'max:120'],
            'working_hours' => ['required', 'array'],
            'working_hours.*' => ['array'],
            'working_hours.*.open' => ['nullable', 'date_format:H:i'],
            'working_hours.*.close' => ['nullable', 'date_format:H:i'],
        ]);

        $contactBefore = [
            'phone' => normalize_phone(showroom_contact('phone')),
            'city' => showroom_city_key(),
            'address' => showroom_contact('address'),
            'email' => showroom_contact('email'),
        ];

        $validated['showroom']['phone'] = normalize_phone($validated['showroom']['phone']);

        $schedule = [];
        $errors = [];
        $openDays = 0;

        for ($day = 0; $day <= 6; $day++) {
            $row = $request->input("working_hours.{$day}", []);
            $closed = ! empty($row['closed']);
            $open = $row['open'] ?? null;
            $close = $row['close'] ?? null;

            if ($closed) {
                $schedule[$day] = null;

                continue;
            }

            if (! $open || ! $close) {
                $errors["working_hours.{$day}.open"] = __('ui.admin.settings.errors.time_required');

                continue;
            }

            if ($close <= $open) {
                $errors["working_hours.{$day}.close"] = __('ui.admin.settings.errors.close_after_open');

                continue;
            }

            $schedule[$day] = ['open' => $open, 'close' => $close];
            $openDays++;
        }

        if ($openDays === 0 && $errors === []) {
            $errors['working_hours'] = __('ui.admin.settings.errors.at_least_one_day');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($schedule as $day => $hours) {
            Setting::put("working_hours.{$day}", json_encode($hours));
        }

        foreach (['phone', 'city', 'address', 'email'] as $field) {
            Setting::put("showroom.{$field}", trim((string) $validated['showroom'][$field]));
        }

        ActivityLogger::log(
            'UPDATE',
            'settings',
            'showroom',
            ['contact' => $contactBefore],
            ['contact' => [
                'phone' => $validated['showroom']['phone'],
                'city' => $validated['showroom']['city'],
                'address' => $validated['showroom']['address'],
                'email' => $validated['showroom']['email'],
            ]],
            'ui.activity.descriptions.settings_updated',
        );

        return redirect()
            ->route('admin.settings.index')
            ->with('success', __('ui.flash.settings_saved'));
    }

    public function updateLogos(Request $request)
    {
        $request->validate([
            'brand' => ['nullable', 'array'],
            'brand.logo_dark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'brand.logo_light' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'brand.mark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'brand.favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'brand.reset_logo_dark' => ['nullable', 'boolean'],
            'brand.reset_logo_light' => ['nullable', 'boolean'],
            'brand.reset_mark' => ['nullable', 'boolean'],
            'brand.reset_favicon' => ['nullable', 'boolean'],
        ]);

        $variants = [
            'logo_dark' => 'dark',
            'logo_light' => 'light',
            'mark' => 'mark',
            'favicon' => 'favicon',
        ];
        $oldValues = [];
        $newValues = [];
        $disk = Storage::disk('public');

        foreach ($variants as $variant => $asset) {
            $key = "brand.{$asset}";
            $current = Setting::get($key);
            $file = $request->file("brand.{$variant}");
            $reset = $request->boolean("brand.reset_{$variant}");

            if ($file) {
                $path = $file->store('brand', 'public');

                if ($current && $disk->exists($current)) {
                    $disk->delete($current);
                }

                Setting::put($key, $path);
                $oldValues[$variant] = $current;
                $newValues[$variant] = $path;

                continue;
            }

            if ($reset && $current) {
                if ($disk->exists($current)) {
                    $disk->delete($current);
                }

                Setting::query()->whereKey($key)->delete();
                $oldValues[$variant] = $current;
                $newValues[$variant] = null;
            }
        }

        if ($newValues !== []) {
            ActivityLogger::log(
                'UPDATE',
                'settings',
                'brand',
                $oldValues,
                $newValues,
                'ui.activity.descriptions.logos_updated',
            );
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', __('ui.flash.logos_saved'));
    }

    /**
     * Save the showroom's social profile links. Empty fields hide the icon
     * in the public footer, and a bare account name is expanded into a URL.
     */
    public function updateSocial(Request $request)
    {
        $request->validate([
            'social' => ['nullable', 'array'],
            'social.*' => ['nullable', 'string', 'max:255'],
        ]);

        $oldValues = [];
        $newValues = [];
        $normalized = [];
        $errors = [];

        foreach (array_keys(social_networks()) as $network) {
            $raw = trim((string) $request->input("social.{$network}", ''));
            $url = social_url($network, $raw);

            if ($raw !== '' && $url === null) {
                $errors["social.{$network}"] = __('ui.admin.settings.social_invalid', [
                    'network' => __('ui.social.'.$network),
                ]);

                continue;
            }

            $normalized[$network] = $url;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($normalized as $network => $url) {
            $current = Setting::get("social.{$network}");

            if ($current === $url) {
                continue;
            }

            Setting::put("social.{$network}", $url);
            $oldValues[$network] = $current;
            $newValues[$network] = $url;
        }

        if ($newValues !== []) {
            ActivityLogger::log(
                'UPDATE',
                'settings',
                'social',
                $oldValues,
                $newValues,
                'ui.activity.descriptions.social_updated',
            );
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', __('ui.flash.social_saved'));
    }

    /**
     * Send a test message so the administrator can confirm the SMTP setup
     * without having to record a real sale.
     */
    public function sendTestEmail(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
        ]);

        if (config('mail.default') === 'log') {
            return back()->with('error', __('ui.flash.test_email_not_configured'));
        }

        $brandName = showroom_name();

        try {
            Mail::raw(
                __('ui.admin.settings.test_email_body', ['name' => $brandName]),
                function ($message) use ($data, $brandName) {
                    $message->to($data['email'])
                        ->subject(__('ui.admin.settings.test_email_subject', ['name' => $brandName]));
                }
            );
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('ui.flash.test_email_failed', ['error' => $e->getMessage()]));
        }

        return back()->with('success', __('ui.flash.test_email_sent', ['email' => $data['email']]));
    }
}
