<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\InvoicePdf;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShowroomColorsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Color Admin',
            'email' => 'color.admin.'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function staff(): User
    {
        return User::factory()->create([
            'name' => 'Color Staff',
            'email' => 'color.staff.'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    private function sale(): Sale
    {
        Notification::fake();

        $brand = Brand::firstOrCreate(
            ['name' => 'ColorTestBrand'],
            ['slug' => 'color-test-brand', 'country' => 'Germany']
        );

        $car = Car::create([
            'brand_id' => $brand->id,
            'stock_no' => 'CLR-'.uniqid(),
            'title' => 'Color Test Car',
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

        $customer = Customer::create([
            'full_name' => 'Color Buyer',
            'email' => 'color.buyer@example.com',
            'phone' => '050-123-4567',
            'national_id' => '034567891',
        ]);

        return app(SaleService::class)->createSale([
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => 500000,
            'payments' => [
                ['method' => 'cash', 'amount' => 500000],
            ],
        ], $this->admin()->id);
    }

    private function saveColor(string $color, array $extra = []): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.colors'), [
                'colors' => array_merge(['primary' => $color], $extra),
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');
    }

    public function test_default_gold_is_used_and_the_static_palette_is_left_untouched(): void
    {
        $this->assertSame('#cfa717', showroom_primary_color());
        $this->assertFalse(showroom_has_custom_color());

        $palette = showroom_color_palette();

        $this->assertSame('#cfa717', $palette['light']['brand']);
        $this->assertGreaterThanOrEqual(5.5, showroom_color_contrast($palette['light']['gold_text'], '#ffffff'));
        $this->assertSame('#14161a', $palette['light']['on_brand']);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#cfa717">', false)
            ->assertDontSee('id="showroom-theme-colors"', false);
    }

    public function test_guests_and_staff_cannot_change_the_site_colors(): void
    {
        $this->put(route('admin.settings.colors'), ['colors' => ['primary' => '#1e5aa8']])
            ->assertRedirect(route('login'));

        $this->actingAs($this->staff())
            ->put(route('admin.settings.colors'), ['colors' => ['primary' => '#1e5aa8']])
            ->assertForbidden();

        $this->assertNull(Setting::get('showroom.primary_color'));
    }

    public function test_admin_can_save_a_primary_color_and_it_recolors_the_site_invoices_and_emails(): void
    {
        $this->saveColor('#1E5AA8');

        $this->assertSame('#1e5aa8', Setting::get('showroom.primary_color'));
        $this->assertSame('#1e5aa8', showroom_primary_color());
        $this->assertTrue(showroom_has_custom_color());

        $palette = showroom_color_palette();

        $this->assertSame('#1e5aa8', $palette['light']['brand']);
        $this->assertSame('#ffffff', $palette['light']['on_brand']);

        $log = AuditLog::where('table_name', 'settings')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('UPDATE', $log->action);
        $this->assertSame('Color Admin', $log->user_name);
        $this->assertSame('#1e5aa8', $log->new_values['primary']);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#1e5aa8">', false)
            ->assertSee('id="showroom-theme-colors"', false)
            ->assertSee('--brand: #1e5aa8;', false)
            ->assertSee('--on-brand: #ffffff;', false)
            ->assertDontSee('--brand: #cfa717;', false);

        auth()->logout();

        $this->get(route('login').'?locale=he')
            ->assertOk()
            ->assertSee('id="showroom-theme-colors"', false)
            ->assertSee('--brand: #1e5aa8;', false);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard').'?locale=he')
            ->assertOk()
            ->assertSee('id="showroom-theme-colors"', false)
            ->assertSee('--brand: #1e5aa8;', false);

        $sale = $this->sale();
        $sale->loadMissing(['car.brand', 'customer', 'user', 'payments']);

        $invoice = view('admin.sales.invoice-pdf', app(InvoicePdf::class)->viewData($sale))->render();

        $this->assertStringContainsString('border: 1px solid '.$palette['document']['border'], $invoice);
        $this->assertStringContainsString($palette['document']['accent'], $invoice);
        $this->assertStringNotContainsString('#c9a227', $invoice);
        $this->assertStringNotContainsString('#a17c1a', $invoice);
        $this->assertStringStartsWith('%PDF', app(InvoicePdf::class)->render($sale));

        $html = view('emails.sale-thank-you', [
            'sale' => $sale,
            'customerName' => $sale->customer->full_name,
        ])->render();

        $this->assertStringContainsString('background: '.$palette['light']['brand'].';', $html);
        $this->assertStringContainsString($palette['document']['accent'], $html);
        $this->assertStringContainsString($palette['light']['brand_soft'], $html);
        $this->assertStringNotContainsString('#c9a227', $html);
        $this->assertStringNotContainsString('#a17c1a', $html);
    }

    public function test_reset_checkbox_and_default_gold_restore_the_bundled_palette(): void
    {
        $this->saveColor('#1e5aa8');

        $this->saveColor('#1e5aa8', ['reset' => '1']);

        $this->assertNull(Setting::get('showroom.primary_color'));
        $this->assertSame('#cfa717', showroom_primary_color());
        $this->assertFalse(showroom_has_custom_color());

        $this->get('/?locale=he')
            ->assertOk()
            ->assertDontSee('id="showroom-theme-colors"', false);

        $this->saveColor('#1e5aa8');
        $this->saveColor('#CFA717');

        $this->assertNull(Setting::get('showroom.primary_color'));

        $log = AuditLog::where('table_name', 'settings')->latest('id')->first();
        $this->assertStringContainsString('colors_updated', (string) $log->description);
    }

    public function test_colors_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.colors'), [
                'colors' => ['primary' => 'blue'],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors(['colors.primary']);

        $this->assertNull(Setting::get('showroom.primary_color'));
    }

    public function test_settings_page_shows_the_color_form_with_the_saved_value(): void
    {
        $this->saveColor('#1e5aa8');

        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.settings.colors_heading'))
            ->assertSee(route('admin.settings.colors'), false)
            ->assertSee('name="colors[primary]"', false)
            ->assertSee('value="#1e5aa8"', false)
            ->assertSee('name="colors[reset]"', false);
    }

    public function test_derived_palettes_stay_readable_for_any_primary_color(): void
    {
        foreach (['#cfa717', '#1e5aa8', '#e11d48', '#16a34a', '#111827', '#fef08a', '#7c3aed', '#0ea5e9'] as $color) {
            $palette = showroom_color_palette($color);

            $this->assertSame($color, $palette['light']['brand']);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $palette['light']['gold_text']);
            $this->assertGreaterThanOrEqual(5.5, showroom_color_contrast($palette['light']['gold_text'], '#ffffff'));
            $this->assertGreaterThanOrEqual(4.5, showroom_color_contrast($palette['light']['on_brand'], $palette['light']['brand']));
            $this->assertGreaterThanOrEqual(4.5, showroom_color_contrast($palette['light']['on_gold_light'], $palette['light']['gold_light']));
        }

        $this->assertSame('#14161a', showroom_color_palette('#fef08a')['light']['on_brand']);
        $this->assertSame('#ffffff', showroom_color_palette('#111827')['light']['on_brand']);
    }
}
