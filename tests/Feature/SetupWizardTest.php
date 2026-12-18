<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'admin' => [
                'name' => 'Dana Showroom',
                'email' => 'dana@example.com',
                'password' => 'StrongPass123',
                'password_confirmation' => 'StrongPass123',
            ],
            'showroom' => [
                'name' => 'Dana Motors',
                'tagline' => 'Drive with confidence',
                'locale' => 'he',
                'primary_color' => '#1E5AA8',
                'phone' => '052-123-4567',
                'email' => 'hello@danamotors.example',
                'city' => 'herzliya',
                'address' => '5 Hertsliya Road',
                'business_type' => 'licensed',
                'business_number' => '034567891',
            ],
        ], $overrides);
    }

    public function test_a_fresh_install_sends_the_login_page_to_the_setup_wizard(): void
    {
        $this->assertFalse(setup_is_complete());

        $this->get(route('login'))->assertRedirect(route('setup.show'));

        $this->get(route('setup.show'))
            ->assertOk()
            ->assertSee(__('ui.setup.heading'))
            ->assertSee('name="admin[name]"', false)
            ->assertSee('name="admin[email]"', false)
            ->assertSee('name="showroom[name]"', false)
            ->assertSee('name="showroom[locale]"', false)
            ->assertSee('name="showroom[primary_color]"', false)
            ->assertSee('name="showroom[phone]"', false)
            ->assertSee('name="showroom[business_type]"', false)
            ->assertSee('name="showroom[business_number]"', false)
            ->assertSee(route('setup.store'), false);

        $this->get(route('setup.show').'?locale=ar')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee(__('ui.setup.heading', [], 'ar'));
    }

    public function test_completing_setup_creates_the_admin_and_saves_the_showroom_settings(): void
    {
        $response = $this->post(route('setup.store'), $this->payload());

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('success', __('ui.flash.setup_complete', [], 'he'));

        $this->assertAuthenticated();

        $admin = User::where('email', 'dana@example.com')->firstOrFail();

        $this->assertSame('Dana Showroom', $admin->name);
        $this->assertSame('dana', $admin->username);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('StrongPass123', $admin->password));
        $this->assertSame($admin->id, auth()->id());

        $this->assertTrue(setup_is_complete());
        $this->assertNotNull(Setting::get('setup.completed_at'));

        $this->assertSame('Dana Motors', Setting::get('showroom.name'));
        $this->assertSame('Drive with confidence', Setting::get('showroom.tagline'));
        $this->assertSame('he', Setting::get('showroom.default_locale'));
        $this->assertSame('#1e5aa8', Setting::get('showroom.primary_color'));
        $this->assertSame('0521234567', Setting::get('showroom.phone'));
        $this->assertSame('hello@danamotors.example', Setting::get('showroom.email'));
        $this->assertSame('herzliya', Setting::get('showroom.city'));
        $this->assertSame('5 Hertsliya Road', Setting::get('showroom.address'));
        $this->assertSame('licensed', Setting::get('tax.business_type'));
        $this->assertSame('034567891', Setting::get('tax.business_number'));
        $this->assertSame('18', Setting::get('tax.vat_rate'));
        $this->assertSame('5000', Setting::get('tax.allocation_threshold'));
        $this->assertTrue(showroom_tax_ready());

        $this->assertSame('he', session('locale'));
        $this->assertSame('Dana Motors', showroom_name());
        $this->assertSame('#1e5aa8', showroom_primary_color());

        $adminLog = AuditLog::where('table_name', 'users')->where('action', 'CREATE')->latest('id')->first();
        $this->assertNotNull($adminLog);
        $this->assertSame('Dana Showroom', $adminLog->user_name);

        $setupLog = AuditLog::where('table_name', 'settings')->latest('id')->first();
        $this->assertNotNull($setupLog);
        $this->assertSame('Dana Showroom', $setupLog->user_name);
        $this->assertStringContainsString('setup_completed', (string) $setupLog->description);
        $this->assertSame('Dana Motors', $setupLog->new_values['name']);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dana Motors');
    }

    public function test_setup_uses_the_default_color_when_the_bundled_gold_is_left_selected(): void
    {
        $this->post(route('setup.store'), $this->payload([
            'showroom' => ['primary_color' => '#CFA717'],
        ]))->assertRedirect(route('admin.dashboard'));

        $this->assertNull(Setting::get('showroom.primary_color'));
        $this->assertFalse(showroom_has_custom_color());
        $this->assertSame('#cfa717', showroom_primary_color());
    }

    public function test_setup_invalid_input_keeps_the_wizard_open(): void
    {
        $this->from(route('setup.show'))
            ->post(route('setup.store'), [
                'admin' => [
                    'name' => '',
                    'email' => 'not-an-email',
                    'password' => 'short',
                    'password_confirmation' => 'different',
                ],
                'showroom' => [
                    'name' => '',
                    'locale' => 'fr',
                    'primary_color' => 'blue',
                    'phone' => '123',
                    'email' => 'bad',
                    'city' => 'unknown',
                    'address' => '',
                    'business_type' => 'not-a-type',
                    'business_number' => '123',
                ],
            ])
            ->assertRedirect(route('setup.show'))
            ->assertSessionHasErrors([
                'admin.name',
                'admin.email',
                'admin.password',
                'showroom.name',
                'showroom.locale',
                'showroom.primary_color',
                'showroom.phone',
                'showroom.email',
                'showroom.city',
                'showroom.address',
                'showroom.business_type',
                'showroom.business_number',
            ]);

        $this->assertSame(0, User::count());
        $this->assertFalse(setup_is_complete());
    }

    public function test_setup_is_locked_after_completion_and_the_new_admin_can_sign_in(): void
    {
        $this->post(route('setup.store'), $this->payload())->assertRedirect(route('admin.dashboard'));

        auth()->logout();

        $this->get(route('setup.show'))->assertRedirect(route('login'));

        $this->post(route('setup.store'), $this->payload([
            'admin' => ['email' => 'second@example.com'],
        ]))->assertRedirect(route('login'));

        $this->assertSame(1, User::count());

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(__('ui.auth.heading'));

        $this->post('/login', [
            'email' => 'dana@example.com',
            'password' => 'StrongPass123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs(User::where('email', 'dana@example.com')->firstOrFail());
    }

    public function test_the_language_chosen_during_setup_becomes_the_default_for_new_visitors(): void
    {
        $this->post(route('setup.store'), $this->payload([
            'showroom' => ['locale' => 'ar'],
        ]))->assertRedirect(route('admin.dashboard'));

        auth()->logout();
        $this->flushSession();

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('ui.nav.browse', [], 'ar'));

        // A visitor who explicitly switches language keeps that choice.
        $this->get('/language/he')->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="he"', false);
    }

    public function test_admin_can_change_the_default_language_from_the_identity_settings(): void
    {
        Setting::put('setup.completed_at', now()->toDateTimeString());

        $admin = User::factory()->create([
            'name' => 'Language Admin',
            'email' => 'language.admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('name="identity[locale]"', false);

        $this->actingAs($admin)
            ->put(route('admin.settings.identity'), [
                'identity' => [
                    'name' => 'Language Motors',
                    'tagline' => '',
                    'locale' => 'ar',
                    'about' => [],
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame('ar', Setting::get('showroom.default_locale'));
        $this->assertSame('ar', showroom_default_locale());

        $log = AuditLog::where('table_name', 'settings')->latest('id')->first();
        $this->assertSame('ar', $log->new_values['locale']);

        auth()->logout();
        $this->flushSession();

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('Language Motors');
    }
}
