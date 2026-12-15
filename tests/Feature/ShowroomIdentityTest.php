<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\SaleThankYou;
use App\Services\InvoicePdf;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShowroomIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Identity Admin',
            'email' => 'identity.admin.'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function staff(): User
    {
        return User::factory()->create([
            'name' => 'Identity Staff',
            'email' => 'identity.staff.'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    private function car(): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'IdentityTestBrand'],
            ['slug' => 'identity-test-brand', 'country' => 'Germany']
        );

        return Car::create([
            'brand_id' => $brand->id,
            'stock_no' => 'IDT-'.uniqid(),
            'title' => 'Identity Test Car',
            'year' => 2024,
            'price' => 500000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ]);
    }

    private function sale(): Sale
    {
        Notification::fake();

        $customer = Customer::create([
            'full_name' => 'Identity Buyer',
            'email' => 'buyer@example.com',
            'phone' => '050-123-4567',
            'national_id' => '034567891',
        ]);

        return app(SaleService::class)->createSale([
            'car_id' => $this->car()->id,
            'customer_id' => $customer->id,
            'sale_price' => 500000,
            'payments' => [
                ['method' => 'cash', 'amount' => 500000],
            ],
        ], $this->admin()->id);
    }

    private function saveIdentity(array $overrides = []): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.identity'), [
                'identity' => array_merge([
                    'name' => 'Apex Motors',
                    'tagline' => 'Performance and Luxury',
                    'about' => [
                        'he' => 'ברוכים הבאים ל:name ב:city.',
                        'ar' => 'مرحباً بكم في :name في :city.',
                        'en' => 'Welcome to :name in :city.',
                    ],
                ], $overrides),
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');
    }

    public function test_defaults_are_used_before_a_custom_identity_is_saved(): void
    {
        $this->assertSame('Nahya Luxury Motors', showroom_name());
        $this->assertSame(__('ui.brand.tagline'), showroom_tagline());
        $this->assertStringContainsString(':name', showroom_about_lines('en'));
        $this->assertStringContainsString('Nahya Luxury Motors', showroom_about('en'));

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('Nahya Luxury Motors')
            ->assertSee(__('ui.home.meta', ['name' => 'Nahya Luxury Motors', 'city' => 'Tel Aviv']));
    }

    public function test_guests_cannot_change_the_showroom_identity(): void
    {
        $this->put(route('admin.settings.identity'), [])
            ->assertRedirect(route('login'));
    }

    public function test_staff_cannot_change_the_showroom_identity(): void
    {
        $this->actingAs($this->staff())
            ->put(route('admin.settings.identity'), [])
            ->assertForbidden();
    }

    public function test_admin_can_save_the_identity_and_it_replaces_the_name_across_the_site(): void
    {
        Setting::put('showroom.city', 'herzliya');

        $this->saveIdentity();

        $this->assertSame('Apex Motors', Setting::get('showroom.name'));
        $this->assertSame('Performance and Luxury', Setting::get('showroom.tagline'));
        $this->assertSame('Welcome to :name in :city.', Setting::get('showroom.about.en'));
        $this->assertSame('مرحباً بكم في :name في :city.', Setting::get('showroom.about.ar'));
        $this->assertSame('ברוכים הבאים ל:name ב:city.', Setting::get('showroom.about.he'));

        $log = AuditLog::where('table_name', 'settings')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('UPDATE', $log->action);
        $this->assertSame('Identity Admin', $log->user_name);
        $this->assertSame('Apex Motors', $log->new_values['name']);

        $car = $this->car();

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('Apex Motors — Luxury car showroom in Herzliya')
            ->assertSee('Apex Motors · Herzliya')
            ->assertSee('Welcome to Apex Motors in Herzliya.')
            ->assertSee('Why <span>Apex Motors?</span>', false)
            ->assertSee('© '.date('Y').' Apex Motors')
            ->assertSee('alt="Apex Motors"', false)
            ->assertDontSee('Nahya Luxury Motors');

        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('مرحباً بكم في Apex Motors في هرتسليا.')
            ->assertSee('لماذا <span>Apex Motors؟</span>', false);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('ברוכים הבאים לApex Motors בהרצליה.')
            ->assertSee('למה <span>Apex Motors?</span>', false);

        $this->get(route('cars.show', $car).'?locale=en')
            ->assertOk()
            ->assertSee('Identity Test Car — Apex Motors')
            ->assertSee('Apex Motors');

        auth()->logout();

        $this->get(route('login').'?locale=en')
            ->assertOk()
            ->assertSee('Sign in — Apex Motors')
            ->assertSee('alt="Apex Motors"', false)
            ->assertDontSee('Nahya Luxury Motors');

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard').'?locale=en')
            ->assertOk()
            ->assertSee('A complete view of Apex Motors performance')
            ->assertSee('alt="Apex Motors"', false)
            ->assertDontSee('Nahya Luxury Motors');
    }

    public function test_identity_is_used_in_invoices_emails_and_sms(): void
    {
        $this->saveIdentity();

        $sale = $this->sale();
        $sale->loadMissing(['car.brand', 'customer', 'user', 'payments']);

        $invoice = view('admin.sales.invoice-pdf', app(InvoicePdf::class)->viewData($sale))->render();

        $this->assertStringContainsString('Apex Motors', $invoice);
        $this->assertStringContainsString('alt="Apex Motors"', $invoice);
        $this->assertStringNotContainsString('Nahya Luxury Motors', $invoice);
        $this->assertStringNotContainsString('NAHYA', $invoice);

        $pdf = app(InvoicePdf::class)->render($sale);
        $this->assertStringStartsWith('%PDF', $pdf);

        $html = view('emails.sale-thank-you', [
            'sale' => $sale,
            'customerName' => $sale->customer->full_name,
        ])->render();

        $this->assertStringContainsString('Apex Motors', $html);
        $this->assertStringContainsString('Performance and Luxury', $html);
        $this->assertStringContainsString('alt="Apex Motors"', $html);
        $this->assertStringContainsString(parse_url(url('/'), PHP_URL_HOST), $html);
        $this->assertStringNotContainsString('Nahya Luxury Motors', $html);
        $this->assertStringNotContainsString('NAHYA', $html);

        $text = view('emails.sale-thank-you-text', [
            'sale' => $sale,
            'customerName' => $sale->customer->full_name,
        ])->render();

        $this->assertStringContainsString('Apex Motors', $text);
        $this->assertStringContainsString('Performance and Luxury', $text);
        $this->assertStringNotContainsString('Nahya Luxury Motors', $text);

        $sms = (new SaleThankYou($sale))->toSms($sale->customer);
        $this->assertStringContainsString('אצל Apex Motors', $sms);
        $this->assertStringNotContainsString('Nahya Luxury Motors', $sms);

        $mail = (new SaleThankYou($sale))->toMail($sale->customer);
        $this->assertStringContainsString('Apex Motors', $mail->subject);
        $this->assertStringNotContainsString('Nahya Luxury Motors', $mail->subject);
    }

    public function test_about_text_falls_back_per_language_when_a_translation_is_empty(): void
    {
        Setting::put('showroom.about.ar', 'نص مخصص لـ :name في :city.');

        $this->assertSame('نص مخصص لـ :name في :city.', showroom_about_lines('ar'));
        $this->assertStringContainsString(':name', showroom_about_lines('en'));
        $this->assertStringContainsString(':city', showroom_about_lines('en'));
        $this->assertStringContainsString('Nahya Luxury Motors', showroom_about('en'));

        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('نص مخصص لـ Nahya Luxury Motors في تل أبيب.');

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('Nahya Luxury Motors is a boutique showroom');
    }

    public function test_empty_identity_fields_restore_the_defaults(): void
    {
        $this->saveIdentity();

        $this->actingAs($this->admin())
            ->put(route('admin.settings.identity'), [
                'identity' => [
                    'name' => '   ',
                    'tagline' => '',
                    'about' => [
                        'he' => '',
                        'ar' => '',
                        'en' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertNull(Setting::get('showroom.name'));
        $this->assertNull(Setting::get('showroom.tagline'));
        $this->assertNull(Setting::get('showroom.about.he'));
        $this->assertNull(Setting::get('showroom.about.ar'));
        $this->assertNull(Setting::get('showroom.about.en'));
        $this->assertSame('Nahya Luxury Motors', showroom_name());
        $this->assertSame(__('ui.brand.tagline'), showroom_tagline());

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('Nahya Luxury Motors')
            ->assertDontSee('Apex Motors');
    }

    public function test_settings_page_shows_the_identity_form_with_saved_values(): void
    {
        $this->saveIdentity();

        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.settings.identity_heading'))
            ->assertSee(route('admin.settings.identity'), false)
            ->assertSee('name="identity[name]"', false)
            ->assertSee('value="Apex Motors"', false)
            ->assertSee('name="identity[about][en]"', false)
            ->assertSee('Welcome to :name in :city.', false);
    }

    public function test_identity_fields_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.identity'), [
                'identity' => [
                    'name' => str_repeat('a', 81),
                    'tagline' => str_repeat('b', 121),
                    'about' => [
                        'en' => str_repeat('c', 3001),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors(['identity.name', 'identity.tagline', 'identity.about.en']);

        $this->assertNull(Setting::get('showroom.name'));
    }
}
