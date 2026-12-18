<?php

use App\Models\Car;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

if (! function_exists('is_rtl')) {
    /**
     * Whether the active interface language is written right-to-left.
     */
    function is_rtl(?string $locale = null): bool
    {
        $locale ??= App::getLocale();

        return (config("app.locales.{$locale}.dir") ?? 'ltr') === 'rtl';
    }
}

if (! function_exists('locale_dir')) {
    function locale_dir(?string $locale = null): string
    {
        return is_rtl($locale) ? 'rtl' : 'ltr';
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount in Israeli new shekels, e.g. ₪950,000.
     */
    function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) $amount, 0, '.', ',');

        return $withSymbol
            ? config('app.currency.symbol', '₪').$formatted
            : $formatted;
    }
}

if (! function_exists('locale_name')) {
    function locale_name(?string $locale = null): string
    {
        $locale ??= App::getLocale();

        return config("app.locales.{$locale}.name", strtoupper($locale));
    }
}

if (! function_exists('localized_route')) {
    /**
     * Build a route while keeping the language query string out of the URL.
     * The locale itself is stored in the session by the SetLocale middleware.
     */
    function localized_route(string $name, mixed $parameters = []): string
    {
        return route($name, $parameters);
    }
}

if (! function_exists('showroom_name')) {
    /**
     * The showroom display name, used everywhere the brand appears.
     * Falling back to the translated default keeps the site working before
     * the name has been customised from the settings page.
     */
    function showroom_name(): string
    {
        $stored = Setting::get('showroom.name');

        return is_string($stored) && trim($stored) !== ''
            ? trim($stored)
            : __('ui.brand.name');
    }
}

if (! function_exists('showroom_tagline')) {
    /**
     * The short line shown under the showroom name, or the translated
     * default when no custom tagline has been saved.
     */
    function showroom_tagline(?string $locale = null): string
    {
        $stored = Setting::get('showroom.tagline');

        if (is_string($stored) && trim($stored) !== '') {
            return trim($stored);
        }

        return __('ui.brand.tagline', [], $locale);
    }
}

if (! function_exists('showroom_about_lines')) {
    /**
     * The editable "About us" text for a language before the :name and
     * :city placeholders are filled in.
     */
    function showroom_about_lines(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $stored = Setting::get("showroom.about.{$locale}");

        if (is_string($stored) && trim($stored) !== '') {
            return trim($stored);
        }

        return (string) __('ui.home.about_text', [], $locale);
    }
}

if (! function_exists('showroom_about')) {
    /**
     * The "About us" paragraph with :name and :city replaced, ready to show.
     */
    function showroom_about(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return strtr(showroom_about_lines($locale), [
            ':name' => showroom_name(),
            ':city' => showroom_city_name($locale),
        ]);
    }
}

if (! function_exists('showroom_default_locale')) {
    /**
     * The language a first-time visitor sees, chosen during setup or in the
     * settings page. Falls back to the application default (Hebrew).
     */
    function showroom_default_locale(): string
    {
        $stored = Setting::get('showroom.default_locale');
        $available = config('app.available_locales', []);

        if (is_string($stored) && in_array($stored, $available, true)) {
            return $stored;
        }

        return in_array('he', $available, true)
            ? 'he'
            : (string) config('app.locale');
    }
}

if (! function_exists('setup_is_complete')) {
    /**
     * Setup is locked as soon as the first administrator exists or the
     * completion marker is stored, so the wizard cannot be replayed later.
     */
    function setup_is_complete(): bool
    {
        return Setting::get('setup.completed_at') !== null
            || User::query()->where('role', User::ROLE_ADMIN)->exists();
    }
}

if (! function_exists('showroom_default_primary_color')) {
    /**
     * The bundled gold accent used when no custom color has been saved.
     */
    function showroom_default_primary_color(): string
    {
        return '#cfa717';
    }
}

if (! function_exists('showroom_primary_color')) {
    /**
     * The primary accent color selected in the settings page, or the bundled
     * gold default when the stored value is missing or invalid.
     */
    function showroom_primary_color(): string
    {
        $stored = Setting::get('showroom.primary_color');

        if (is_string($stored) && preg_match('/^#[0-9a-fA-F]{6}$/', trim($stored))) {
            return strtolower(trim($stored));
        }

        return showroom_default_primary_color();
    }
}

if (! function_exists('showroom_has_custom_color')) {
    /**
     * Whether a non-default accent color is stored. The default theme is
     * left to the static stylesheet so it stays pixel-identical.
     */
    function showroom_has_custom_color(): bool
    {
        $stored = Setting::get('showroom.primary_color');

        return is_string($stored)
            && preg_match('/^#[0-9a-fA-F]{6}$/', trim($stored))
            && strtolower(trim($stored)) !== showroom_default_primary_color();
    }
}

if (! function_exists('showroom_color_hex_rgb')) {
    /**
     * @return array{0: int, 1: int, 2: int}
     */
    function showroom_color_hex_rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }
}

if (! function_exists('showroom_color_rgb_hex')) {
    /**
     * @param  array{0: float|int, 1: float|int, 2: float|int}  $rgb
     */
    function showroom_color_rgb_hex(array $rgb): string
    {
        $clamp = static fn ($value): int => max(0, min(255, (int) round($value)));

        return sprintf('#%02x%02x%02x', $clamp($rgb[0]), $clamp($rgb[1]), $clamp($rgb[2]));
    }
}

if (! function_exists('showroom_color_mix')) {
    /**
     * Blend a color toward another one. $amount is the proportion of $to.
     */
    function showroom_color_mix(string $from, string $to, float $amount): string
    {
        $a = showroom_color_hex_rgb($from);
        $b = showroom_color_hex_rgb($to);
        $amount = max(0.0, min(1.0, $amount));

        return showroom_color_rgb_hex([
            $a[0] * (1 - $amount) + $b[0] * $amount,
            $a[1] * (1 - $amount) + $b[1] * $amount,
            $a[2] * (1 - $amount) + $b[2] * $amount,
        ]);
    }
}

if (! function_exists('showroom_color_luminance')) {
    function showroom_color_luminance(string $hex): float
    {
        $channels = array_map(static function (int $value): float {
            $channel = $value / 255;

            return $channel <= 0.03928
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4;
        }, showroom_color_hex_rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}

if (! function_exists('showroom_color_contrast')) {
    /**
     * WCAG contrast ratio between two hex colors.
     */
    function showroom_color_contrast(string $first, string $second): float
    {
        $a = showroom_color_luminance($first);
        $b = showroom_color_luminance($second);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }
}

if (! function_exists('showroom_color_on')) {
    /**
     * Pick the readable foreground (dark ink or white) for a background.
     */
    function showroom_color_on(string $background): string
    {
        $dark = '#14161a';
        $light = '#ffffff';
        $darkRatio = showroom_color_contrast($background, $dark);
        $lightRatio = showroom_color_contrast($background, $light);

        if ($darkRatio >= $lightRatio) {
            if ($darkRatio >= 4.5) {
                return $dark;
            }

            return showroom_color_contrast($background, '#000000') > showroom_color_contrast($background, $light)
                ? '#000000'
                : $light;
        }

        if ($lightRatio >= 4.5) {
            return $light;
        }

        return showroom_color_contrast($background, '#000000') > $lightRatio
            ? '#000000'
            : $light;
    }
}

if (! function_exists('showroom_color_darken_for_contrast')) {
    /**
     * Darken a color just enough to be readable on a light background.
     */
    function showroom_color_darken_for_contrast(string $hex, string $against = '#ffffff', float $minimum = 5.5): string
    {
        if (showroom_color_contrast($hex, $against) >= $minimum) {
            return strtolower($hex);
        }

        for ($amount = 0.05; $amount <= 0.95; $amount += 0.05) {
            $candidate = showroom_color_mix($hex, '#000000', $amount);

            if (showroom_color_contrast($candidate, $against) >= $minimum) {
                return $candidate;
            }
        }

        return '#000000';
    }
}

if (! function_exists('showroom_color_palette')) {
    /**
     * Derive the light, dark and document colors from one primary accent.
     * Keeping a single editable color ensures every component stays in tune.
     *
     * @return array<string, array<string, string>>
     */
    function showroom_color_palette(?string $color = null): array
    {
        $primary = is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', trim($color))
            ? strtolower(trim($color))
            : showroom_primary_color();

        $brandRgb = showroom_color_hex_rgb($primary);
        $rgb = implode(', ', $brandRgb);

        $light = [
            'brand' => $primary,
            'brand_dark' => showroom_color_mix($primary, '#000000', 0.14),
            'brand_soft' => showroom_color_mix($primary, '#ffffff', 0.90),
            'gold_text' => showroom_color_darken_for_contrast($primary, '#ffffff', 5.5),
            'gold_light' => showroom_color_mix($primary, '#ffffff', 0.42),
            'brand_rgb' => $rgb,
            'on_brand' => showroom_color_on($primary),
            'card_hover_border' => showroom_color_mix($primary, '#ffffff', 0.65),
        ];
        $light['on_gold_light'] = showroom_color_on($light['gold_light']);
        $light['auth_gradient'] = 'linear-gradient(135deg, #ffffff 0%, '.$light['brand_soft'].' 100%)';

        $darkBrand = showroom_color_mix($primary, '#ffffff', 0.10);
        $darkRgb = implode(', ', showroom_color_hex_rgb($darkBrand));
        $darkAuthEnd = showroom_color_mix($primary, '#0d0f13', 0.90);

        $dark = [
            'brand' => $darkBrand,
            'brand_dark' => showroom_color_mix($primary, '#000000', 0.05),
            'brand_soft' => 'rgba('.$darkRgb.', 0.14)',
            'gold_text' => showroom_color_mix($primary, '#ffffff', 0.45),
            'gold_light' => showroom_color_mix($primary, '#ffffff', 0.55),
            'brand_rgb' => $darkRgb,
            'on_brand' => showroom_color_on($darkBrand),
            'card_hover_border' => 'rgba('.$darkRgb.', 0.45)',
        ];
        $dark['on_gold_light'] = showroom_color_on($dark['gold_light']);
        $dark['auth_gradient'] = 'linear-gradient(135deg, #0d0f13 0%, '.$darkAuthEnd.' 100%)';

        return [
            'primary' => $primary,
            'light' => $light,
            'dark' => $dark,
            'document' => [
                'accent' => $light['gold_text'],
                'border' => showroom_color_mix($primary, '#000000', 0.03),
                'on_dark' => $dark['gold_text'],
            ],
        ];
    }
}

if (! function_exists('footer_car_categories')) {
    /**
     * Body-type categories available in the public inventory, in a stable order.
     *
     * @return array<int, string>
     */
    function footer_car_categories(): array
    {
        $order = ['sedan', 'suv', 'coupe', 'convertible', 'hatchback', 'pickup'];

        $available = Car::query()
            ->where('status', 'available')
            ->whereNotNull('body_type')
            ->pluck('body_type')
            ->unique()
            ->all();

        $categories = array_values(array_intersect($order, $available));

        return $categories !== [] ? $categories : $order;
    }
}

if (! function_exists('showroom_contact')) {
    /**
     * A showroom contact field saved in settings, falling back to the
     * translated default when no value has been stored yet.
     */
    function showroom_contact(string $field): string
    {
        $defaults = [
            'phone' => __('ui.footer.phone'),
            'address' => __('ui.footer.address'),
            'email' => __('ui.footer.email'),
        ];

        $stored = Setting::get("showroom.{$field}");

        $value = is_string($stored) && trim($stored) !== ''
            ? $stored
            : ($defaults[$field] ?? '');

        return $field === 'phone' ? format_phone($value) : $value;
    }
}

if (! function_exists('showroom_city_key')) {
    /**
     * The selected city key, validated against the configured city list.
     */
    function showroom_city_key(): string
    {
        $cities = config('showroom.cities', []);
        $stored = Setting::get('showroom.city');

        if (is_string($stored) && array_key_exists($stored, $cities)) {
            return $stored;
        }

        $default = config('showroom.default_city');

        return array_key_exists($default, $cities) ? $default : (string) array_key_first($cities);
    }
}

if (! function_exists('showroom_city_name')) {
    /**
     * The selected city rendered in the active (or requested) language.
     */
    function showroom_city_name(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $city = config('showroom.cities.'.showroom_city_key(), []);

        return $city[$locale] ?? $city['he'] ?? showroom_city_key();
    }
}

if (! function_exists('showroom_full_address')) {
    /**
     * Street address and city combined for the public footer.
     */
    function showroom_full_address(): string
    {
        $line = trim(showroom_contact('address'));
        $city = showroom_city_name();

        return $line !== '' ? $line.', '.$city : $city;
    }
}

if (! function_exists('social_networks')) {
    /**
     * Supported social networks and the URL prefix used to turn a bare
     * account name into a full profile link.
     *
     * @return array<string, string>
     */
    function social_networks(): array
    {
        return [
            'instagram' => 'https://www.instagram.com/',
            'facebook' => 'https://www.facebook.com/',
            'tiktok' => 'https://www.tiktok.com/@',
        ];
    }
}

if (! function_exists('social_hosts')) {
    /**
     * Hosts accepted for each network, so a link pasted into the Instagram
     * field cannot point somewhere else.
     *
     * @return array<string, list<string>>
     */
    function social_hosts(): array
    {
        return [
            'instagram' => ['instagram.com'],
            'facebook' => ['facebook.com', 'fb.com'],
            'tiktok' => ['tiktok.com'],
        ];
    }
}

if (! function_exists('social_url_is_valid')) {
    /**
     * Check that a full URL uses http(s) and belongs to the given network.
     */
    function social_url_is_valid(string $network, string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        if (! in_array($host, social_hosts()[$network] ?? [], true)) {
            return false;
        }

        return trim((string) ($parts['path'] ?? ''), '/') !== '';
    }
}

if (! function_exists('social_url')) {
    /**
     * Accept a profile link or a bare account name and return a full URL.
     * Anything unusable returns null so the caller can report an error.
     */
    function social_url(string $network, ?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || ! array_key_exists($network, social_networks())) {
            return null;
        }

        // No scheme: a value containing a slash is a pasted link, anything
        // else is the account name typed without the leading "@" or "#".
        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $value)) {
            if (! str_contains($value, '/')) {
                $handle = ltrim($value, '@#');

                if (preg_match('/^[A-Za-z0-9._-]{1,80}$/', $handle) !== 1) {
                    return null;
                }

                return social_networks()[$network].$handle;
            }

            $value = 'https://'.ltrim($value, '/');
        }

        return social_url_is_valid($network, $value) ? $value : null;
    }
}

if (! function_exists('social_links')) {
    /**
     * Saved social profiles, keyed by network, ready for the public footer.
     *
     * @return array<string, string>
     */
    function social_links(): array
    {
        $links = [];

        foreach (array_keys(social_networks()) as $network) {
            $url = social_url($network, Setting::get("social.{$network}"));

            if ($url !== null) {
                $links[$network] = $url;
            }
        }

        return $links;
    }
}

if (! function_exists('to_western_digits')) {
    /**
     * Convert Arabic-Indic and Persian digits to Western digits.
     */
    function to_western_digits(?string $value): string
    {
        $eastern = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

        return str_replace(
            array_merge($eastern, $persian),
            array_merge(range(0, 9), range(0, 9)),
            (string) $value
        );
    }
}

if (! function_exists('normalize_phone')) {
    /**
     * Normalize an Israeli phone number to its local form starting with 0.
     * Accepts +972, 00972, 972 and Arabic-Indic digits.
     */
    function normalize_phone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', to_western_digits((string) $phone));

        if ($digits === null || $digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00972')) {
            $digits = '0'.substr($digits, 5);
        } elseif (str_starts_with($digits, '972')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (! str_starts_with($digits, '0') && strlen($digits) >= 8) {
            $digits = '0'.$digits;
        }

        return $digits;
    }
}

if (! function_exists('format_phone')) {
    /**
     * Display a local Israeli phone number with dashes, e.g. 052-123-4567.
     */
    function format_phone(?string $phone): string
    {
        $digits = normalize_phone($phone);

        if ($digits === '') {
            return '';
        }

        $length = strlen($digits);

        if ($length === 10) {
            return substr($digits, 0, 3).'-'.substr($digits, 3, 3).'-'.substr($digits, 6);
        }

        if ($length === 9) {
            return substr($digits, 0, 2).'-'.substr($digits, 2, 3).'-'.substr($digits, 5);
        }

        return implode('-', str_split($digits, 3));
    }
}

if (! function_exists('e164_phone')) {
    /**
     * Convert a phone number to the E.164 form used by SMS gateways,
     * e.g. 052-123-4567 becomes +972521234567.
     */
    function e164_phone(?string $phone, string $countryCode = '+972'): string
    {
        $raw = trim(to_western_digits((string) $phone));

        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, '+')) {
            $digits = preg_replace('/\D+/', '', $raw);

            return $digits ? '+'.$digits : '';
        }

        $digits = normalize_phone($raw);

        if ($digits === '') {
            return '';
        }

        return str_starts_with($digits, '0')
            ? $countryCode.substr($digits, 1)
            : $countryCode.$digits;
    }
}

if (! function_exists('is_valid_israeli_phone')) {
    /**
     * Whether the value is a plausible Israeli local phone number (9 or 10 digits).
     */
    function is_valid_israeli_phone(?string $phone): bool
    {
        $digits = normalize_phone($phone);

        return (bool) preg_match('/^0[2-9]\d{7,8}$/', $digits);
    }
}

if (! function_exists('showroom_map_query')) {
    /**
     * Location string understood by Google Maps and Waze. The English city
     * name is used so both services resolve the showroom in every language.
     */
    function showroom_map_query(): string
    {
        $line = trim(showroom_contact('address'));
        $city = showroom_city_name('en');

        return $line !== '' ? $line.', '.$city.', Israel' : $city.', Israel';
    }
}

if (! function_exists('google_maps_url')) {
    /**
     * Google Maps search link for the showroom location.
     */
    function google_maps_url(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(showroom_map_query());
    }
}

if (! function_exists('phone_href')) {
    /**
     * Build a tel: link from a local phone number.
     */
    function phone_href(?string $phone): string
    {
        return 'tel:'.normalize_phone($phone);
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * WhatsApp chat link for the showroom phone number in international form.
     */
    function whatsapp_url(?string $message = null): string
    {
        $number = ltrim(e164_phone(showroom_contact('phone')), '+');

        $url = 'https://wa.me/'.$number;

        return $message !== null && trim($message) !== ''
            ? $url.'?text='.rawurlencode($message)
            : $url;
    }
}

if (! function_exists('normalize_national_id')) {
    /**
     * Normalize an Israeli national ID to nine digits, padding short values.
     */
    function normalize_national_id(?string $nationalId): string
    {
        $digits = preg_replace('/\D+/', '', to_western_digits((string) $nationalId));

        if ($digits === null || $digits === '') {
            return '';
        }

        if (strlen($digits) < 9) {
            $digits = str_pad($digits, 9, '0', STR_PAD_LEFT);
        }

        return $digits;
    }
}

if (! function_exists('is_valid_israeli_id')) {
    /**
     * Validate an Israeli national ID using its check digit.
     */
    function is_valid_israeli_id(?string $nationalId): bool
    {
        $id = preg_replace('/\D+/', '', to_western_digits((string) $nationalId));

        if ($id === null || ! preg_match('/^\d{9}$/', $id)) {
            return false;
        }

        $sum = 0;

        for ($i = 0; $i < 9; $i++) {
            $value = (int) $id[$i] * ($i % 2 === 0 ? 1 : 2);

            if ($value > 9) {
                $value -= 9;
            }

            $sum += $value;
        }

        return $sum % 10 === 0;
    }
}

if (! function_exists('drive_label')) {
    /**
     * Render a car drive type with a multiplication sign (4×4 / 4×2).
     */
    function drive_label(?string $drive): string
    {
        return match ($drive) {
            '4x4' => '4×4',
            '4x2' => '4×2',
            default => (string) $drive,
        };
    }
}

if (! function_exists('parse_number')) {
    /**
     * Convert a formatted user input such as "1,250,000" or "١٢٥٠٠٠٠" to a number.
     */
    function parse_number(mixed $value): int|float|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = preg_replace('/[^\d.\-]/', '', to_western_digits((string) $value));

        if ($clean === null || $clean === '' || $clean === '-' || $clean === '.') {
            return null;
        }

        return str_contains($clean, '.') ? (float) $clean : (int) $clean;
    }
}

if (! function_exists('normalize_license_plate')) {
    /**
     * Normalize an Israeli license plate to 5-8 western digits.
     */
    function normalize_license_plate(?string $plate): ?string
    {
        $digits = preg_replace('/\D+/', '', to_western_digits((string) $plate));

        if ($digits === null || strlen($digits) < 5 || strlen($digits) > 8) {
            return null;
        }

        return $digits;
    }
}

if (! function_exists('gmail_compose_href')) {
    /**
     * Build a Gmail compose link for the given address.
     */
    function gmail_compose_href(?string $email, ?string $subject = null): string
    {
        $url = 'https://mail.google.com/mail/?view=cm&fs=1&to='.rawurlencode((string) $email);

        if ($subject !== null && $subject !== '') {
            $url .= '&su='.rawurlencode($subject);
        }

        return $url;
    }
}

if (! function_exists('set_audit_context')) {
    /**
     * Store the current user, IP and user agent in the database session so
     * triggers can attach them to the audit rows they create.
     */
    function set_audit_context(?int $userId = null): void
    {
        try {
            $user = $userId && $userId !== auth()->id()
                ? User::find($userId)
                : auth()->user();

            $ip = (string) request()->ip();
            $userAgent = substr((string) request()->userAgent(), 0, 500);

            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select(
                    "SELECT set_config('app.audit_user_id', ?, false), set_config('app.audit_user_name', ?, false), set_config('app.audit_ip', ?, false), set_config('app.audit_user_agent', ?, false)",
                    [
                        (string) ($user?->id ?? ''),
                        (string) ($user?->name ?? ''),
                        $ip,
                        $userAgent,
                    ]
                );
            } else {
                DB::statement('SET @audit_user_id = ?, @audit_user_name = ?, @audit_ip = ?, @audit_user_agent = ?', [
                    $user?->id,
                    $user?->name,
                    $ip,
                    $userAgent,
                ]);
            }
        } catch (Throwable) {
            // The connection may not support session variables (e.g. SQLite tests).
        }
    }
}

if (! function_exists('brand_asset_url')) {
    /**
     * Resolve one of the showroom brand assets, preferring a logo uploaded
     * from the settings page and falling back to the bundled artwork.
     */
    function brand_asset_url(string $variant): string
    {
        $defaults = [
            'dark' => 'images/brand/logo-dark.png',
            'light' => 'images/brand/logo-light.png',
            'mark' => 'images/brand/logo-mark.png',
            'favicon' => 'favicon.png',
        ];

        $fallback = asset($defaults[$variant] ?? $defaults['dark']);
        $stored = Setting::get("brand.{$variant}");

        if (! is_string($stored) || trim($stored) === '') {
            return $fallback;
        }

        $disk = Storage::disk('public');

        // The local disk needs an existence check and a cache-busting stamp.
        // Object storage keys change on every upload, so the URL is enough.
        if (config('filesystems.disks.public.driver') !== 'local') {
            return $disk->url($stored);
        }

        if (! $disk->exists($stored)) {
            return $fallback;
        }

        return $disk->url($stored).'?v='.$disk->lastModified($stored);
    }
}

if (! function_exists('brand_asset_data_uri')) {
    /**
     * Embed a brand asset directly in a document as a data URI. Used by the
     * PDF invoice, where the renderer cannot reliably fetch remote files.
     */
    function brand_asset_data_uri(string $variant, bool $onWhite = false): string
    {
        $defaults = [
            'dark' => 'images/brand/logo-dark.png',
            'light' => 'images/brand/logo-light.png',
            'mark' => 'images/brand/logo-mark.png',
            'favicon' => 'favicon.png',
        ];

        $relative = $defaults[$variant] ?? $defaults['dark'];
        $stored = Setting::get("brand.{$variant}");
        $bytes = null;
        $mime = 'image/png';

        if (is_string($stored) && trim($stored) !== '') {
            try {
                $disk = Storage::disk('public');
                if ($disk->exists($stored)) {
                    $bytes = $disk->get($stored);
                    $mime = $disk->mimeType($stored) ?: $mime;
                }
            } catch (Throwable) {
                $bytes = null;
            }
        }

        if ($bytes === null) {
            $path = public_path($relative);
            if (! is_file($path)) {
                return '';
            }
            $bytes = file_get_contents($path);
            $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'ico' => 'image/x-icon',
                default => 'image/png',
            };
        }

        if ($bytes === false || $bytes === '') {
            return '';
        }

        // PDF renderers can flatten PNG transparency into grayscale. Composite
        // the artwork onto white so printed invoices keep the gold tones.
        if ($onWhite) {
            $image = @imagecreatefromstring($bytes);

            if ($image !== false) {
                $width = imagesx($image);
                $height = imagesy($image);
                $flat = imagecreatetruecolor($width, $height);
                imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
                imagealphablending($flat, true);
                imagecopy($flat, $image, 0, 0, 0, 0, $width, $height);

                ob_start();
                imagepng($flat, null, 9);
                $flattened = ob_get_clean();

                if (is_string($flattened) && $flattened !== '') {
                    $bytes = $flattened;
                    $mime = 'image/png';
                }

                imagedestroy($flat);
                imagedestroy($image);
            }
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}

if (! function_exists('working_schedule')) {
    /**
     * Weekly opening hours as an array keyed by day number (0 = Sunday).
     * A null entry means the showroom is closed that day.
     */
    function working_schedule(): array
    {
        $schedule = config('app.working_hours.day', []);
        $stored = Setting::query()
            ->where('key', 'like', 'working_hours.%')
            ->pluck('value', 'key');

        for ($day = 0; $day <= 6; $day++) {
            $key = "working_hours.{$day}";

            if (! $stored->has($key)) {
                continue;
            }

            $entry = json_decode((string) $stored->get($key), true);

            if (
                is_array($entry)
                && isset($entry['open'], $entry['close'])
                && preg_match('/^\d{2}:\d{2}$/', (string) $entry['open'])
                && preg_match('/^\d{2}:\d{2}$/', (string) $entry['close'])
            ) {
                $schedule[$day] = ['open' => $entry['open'], 'close' => $entry['close']];
            } else {
                $schedule[$day] = null;
            }
        }

        return $schedule;
    }
}

if (! function_exists('working_schedule_lines')) {
    /**
     * Human-readable opening hours, grouping consecutive days that share hours.
     *
     * @return array<int, array{days: string, hours: string, closed: bool, open: ?string, close: ?string}>
     */
    function working_schedule_lines(?array $schedule = null): array
    {
        $schedule ??= working_schedule();
        $lines = [];
        $start = 0;

        while ($start <= 6) {
            $current = $schedule[$start] ?? null;
            $end = $start;

            while ($end + 1 <= 6 && ($schedule[$end + 1] ?? null) === $current) {
                $end++;
            }

            $lines[] = [
                'days' => $start === $end
                    ? __('ui.days.'.$start)
                    : __('ui.days.'.$start).' – '.__('ui.days.'.$end),
                'hours' => $current === null
                    ? __('ui.working_hours.closed')
                    : $current['open'].' – '.$current['close'],
                'closed' => $current === null,
                'open' => $current['open'] ?? null,
                'close' => $current['close'] ?? null,
            ];

            $start = $end + 1;
        }

        return $lines;
    }
}

if (! function_exists('showroom_business_type')) {
    /**
     * The showroom's VAT registration type: licensed (עוסק מורשה),
     * company (חברה בע״מ) or exempt (עוסק פטור).
     */
    function showroom_business_type(): string
    {
        $value = Setting::get('tax.business_type', 'licensed');

        return in_array($value, ['licensed', 'company', 'exempt'], true) ? $value : 'licensed';
    }
}

if (! function_exists('showroom_business_number')) {
    /**
     * The registered business number (ע.מ / ח.פ). While it is empty the
     * showroom cannot issue a tax invoice and gets a sale confirmation only.
     */
    function showroom_business_number(): string
    {
        return trim((string) Setting::get('tax.business_number', ''));
    }
}

if (! function_exists('showroom_business_number_label')) {
    /**
     * The label for the business number: ח.פ for a company, ע.מ otherwise.
     */
    function showroom_business_number_label(): string
    {
        return showroom_business_type() === 'company' ? 'ח.פ' : 'ע.מ';
    }
}

if (! function_exists('showroom_tax_ready')) {
    /**
     * Whether the showroom has the details needed to issue a tax document.
     */
    function showroom_tax_ready(): bool
    {
        return showroom_business_number() !== '';
    }
}

if (! function_exists('showroom_is_exempt')) {
    function showroom_is_exempt(): bool
    {
        return showroom_business_type() === 'exempt';
    }
}

if (! function_exists('showroom_vat_rate')) {
    /**
     * The VAT rate in percent. 18% since 1 January 2025.
     */
    function showroom_vat_rate(): float
    {
        $rate = (float) Setting::get('tax.vat_rate', '18');

        return ($rate > 0 && $rate <= 100) ? $rate : 18.0;
    }
}

if (! function_exists('showroom_allocation_threshold')) {
    /**
     * The taxable amount above which a business customer needs an allocation
     * number. The statutory ceiling has been 5,000 ₪ since 1 June 2026.
     */
    function showroom_allocation_threshold(): float
    {
        $threshold = Setting::get('tax.allocation_threshold');

        if ($threshold === null || trim($threshold) === '') {
            return 5000.0;
        }

        $parsed = parse_number($threshold);

        if ($parsed === null) {
            return 5000.0;
        }

        return max(0.0, (float) $parsed);
    }
}
