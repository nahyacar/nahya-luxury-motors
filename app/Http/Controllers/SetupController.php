<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Rules\BusinessNumber;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SetupController extends Controller
{
    /**
     * First-run wizard shown while the installation has no administrator yet.
     */
    public function show()
    {
        if (setup_is_complete()) {
            return redirect()->route('login');
        }

        return view('setup.index', [
            'cities' => config('showroom.cities', []),
            'defaultLocale' => showroom_default_locale(),
            'defaultColor' => showroom_default_primary_color(),
        ]);
    }

    /**
     * Create the first administrator, save the initial showroom identity,
     * contact details and accent color, then sign the administrator in.
     */
    public function store(Request $request)
    {
        if (setup_is_complete()) {
            return redirect()->route('login');
        }

        $request->merge([
            'showroom' => array_merge((array) $request->input('showroom', []), [
                'phone' => normalize_phone($request->input('showroom.phone')),
                'business_number' => preg_replace(
                    '/\D+/',
                    '',
                    to_western_digits((string) $request->input('showroom.business_number', ''))
                ),
            ]),
        ]);

        $data = $request->validate([
            'admin' => ['required', 'array'],
            'admin.name' => ['required', 'string', 'max:120'],
            'admin.email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'admin.password' => ['required', 'string', 'min:8', 'confirmed'],

            'showroom' => ['required', 'array'],
            'showroom.name' => ['required', 'string', 'max:80'],
            'showroom.tagline' => ['nullable', 'string', 'max:120'],
            'showroom.locale' => ['required', Rule::in(config('app.available_locales', []))],
            'showroom.primary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'showroom.phone' => ['required', 'string', new IsraeliPhone],
            'showroom.email' => ['required', 'email', 'max:120'],
            'showroom.city' => ['required', Rule::in(array_keys(config('showroom.cities', [])))],
            'showroom.address' => ['required', 'string', 'max:200'],
            'showroom.business_type' => ['required', Rule::in(['licensed', 'company', 'exempt'])],
            'showroom.business_number' => ['required', 'string', new BusinessNumber],
        ], [
            'showroom.business_type.required' => __('ui.validation.business_type_required', [], $request->input('showroom.locale') ?: 'he'),
            'showroom.business_number.required' => __('ui.validation.business_number_required', [], $request->input('showroom.locale') ?: 'he'),
            'showroom.business_number.business_number' => __('ui.validation.business_number', [], $request->input('showroom.locale') ?: 'he'),
        ]);

        $showroom = $data['showroom'];
        $locale = $showroom['locale'];
        $color = strtolower(trim((string) ($showroom['primary_color'] ?? '')));
        $tagline = trim((string) ($showroom['tagline'] ?? ''));
        $adminEmail = trim($data['admin']['email']);

        $admin = DB::transaction(function () use ($data, $showroom, $locale, $color, $tagline, $adminEmail) {
            $admin = User::create([
                'name' => trim($data['admin']['name']),
                'email' => $adminEmail,
                'username' => User::usernameFromEmail($adminEmail),
                'password' => $data['admin']['password'],
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);

            Setting::put('showroom.name', trim($showroom['name']));
            Setting::put('showroom.default_locale', $locale);

            if ($tagline !== '') {
                Setting::put('showroom.tagline', $tagline);
            }

            if ($color !== '' && $color !== showroom_default_primary_color()) {
                Setting::put('showroom.primary_color', $color);
            }

            foreach (['phone', 'city', 'address', 'email'] as $field) {
                Setting::put("showroom.{$field}", trim((string) $showroom[$field]));
            }

            Setting::put('tax.business_type', $showroom['business_type']);
            Setting::put('tax.business_number', trim((string) $showroom['business_number']));
            Setting::put('tax.vat_rate', '18');
            Setting::put('tax.allocation_threshold', '5000');

            Setting::put('setup.completed_at', now()->toDateTimeString());

            return $admin;
        });

        Auth::login($admin);
        $request->session()->regenerate();
        $request->session()->put('locale', $locale);

        ActivityLogger::log(
            'CREATE',
            'users',
            $admin->id,
            null,
            $admin->only(['name', 'email', 'username', 'role', 'is_active']),
            'ui.activity.descriptions.user_created',
            ['name' => $admin->name],
        );

        ActivityLogger::log(
            'UPDATE',
            'settings',
            'setup',
            null,
            [
                'name' => showroom_name(),
                'locale' => $locale,
                'primary_color' => showroom_primary_color(),
                'business_type' => showroom_business_type(),
                'business_number' => showroom_business_number(),
            ],
            'ui.activity.descriptions.setup_completed',
            ['name' => showroom_name()],
        );

        return redirect()
            ->route('admin.dashboard')
            ->with('success', __('ui.flash.setup_complete', [], $locale));
    }
}
