<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Services\InvoicePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesAndIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Sales Admin',
            'email' => 'sales@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ], $overrides));
    }

    private function car(array $overrides = []): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'IdentityBrand'],
            ['slug' => 'identity-brand', 'country' => 'Germany']
        );

        return Car::create(array_merge([
            'brand_id' => $brand->id,
            'stock_no' => 'NLM-ID-'.uniqid(),
            'title' => 'Identity Test Car',
            'year' => 2024,
            'price' => 1000000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ], $overrides));
    }

    public function test_israeli_identity_helpers_validate_and_normalize(): void
    {
        $this->assertSame('034567891', normalize_national_id('٠٣٤٥٦٧٨٩١'));
        $this->assertTrue(is_valid_israeli_id('034567891'));
        $this->assertTrue(is_valid_israeli_id('034-567-891'));
        $this->assertFalse(is_valid_israeli_id('034567892'));

        $this->assertSame('0521234567', normalize_phone('+972 52 123 4567'));
        $this->assertSame('052-123-4567', format_phone('+972521234567'));
        $this->assertSame('+972521234567', e164_phone('052-123-4567'));
        $this->assertSame('+972521234567', e164_phone('+972 52 123 4567'));
        $this->assertTrue(is_valid_israeli_phone('052-123-4567'));

        $this->assertSame(1250000, parse_number('1,250,000'));
        $this->assertSame(1250000, parse_number('١٢٥٠٠٠٠'));
    }

    public function test_customer_can_be_looked_up_and_quick_added_by_national_id(): void
    {
        $admin = $this->admin();
        $customer = Customer::create([
            'full_name' => 'Existing Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
            'city' => 'Tel Aviv',
            'address' => 'Herzl 10',
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.customers.lookup', ['national_id' => '034567891']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.city', 'Tel Aviv')
            ->assertJsonPath('customer.address', 'Herzl 10');

        $this->actingAs($admin)
            ->postJson(route('admin.customers.quick'), [
                'full_name' => 'New Buyer',
                'phone' => '٠٥٣-٢٢٢-٣٣٤٤',
                'national_id' => '٠٣٤-٥٦٧-٩٠٩',
                'city' => 'Haifa',
                'address' => 'Allenby 5',
            ])
            ->assertCreated()
            ->assertJsonPath('customer.national_id', '034567909')
            ->assertJsonPath('customer.phone', '053-222-3344')
            ->assertJsonPath('customer.city', 'Haifa')
            ->assertJsonPath('customer.address', 'Allenby 5');

        $this->assertDatabaseHas('customers', [
            'full_name' => 'New Buyer',
            'phone' => '0532223344',
            'national_id' => '034567909',
            'city' => 'Haifa',
            'address' => 'Allenby 5',
        ]);
    }

    public function test_invoice_can_be_downloaded_as_a_pdf(): void
    {
        $admin = $this->admin();
        $car = $this->car();
        Customer::create([
            'full_name' => 'Invoice Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
        ]);

        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'national_id' => '034567891',
            'sale_price' => '1,000,000',
            'payments' => [
                ['method' => 'cash', 'amount' => '1,000,000'],
            ],
        ])->assertRedirect(route('admin.sales.index'));

        $sale = Sale::firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.sales.invoice', $sale));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $sale->load(['car.brand', 'customer', 'user', 'payments']);

        $html = view('admin.sales.invoice-pdf', app(InvoicePdf::class)->viewData($sale))->render();

        $this->assertStringContainsString('חשבונית מכירה', $html);
        $this->assertStringContainsString('פרטי הלקוח', $html);
        $this->assertStringContainsString('פרטי הרכב', $html);
        $this->assertStringContainsString('חתימת הלקוח', $html);
        $this->assertStringContainsString('alt="שולם"', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
    }

    public function test_sale_can_be_paid_with_multiple_methods_and_partially(): void
    {
        $admin = $this->admin();
        $car = $this->car();
        $customer = Customer::create([
            'full_name' => 'Split Payment Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.sales.store'), [
                'car_id' => $car->id,
                'national_id' => '034567891',
                'sale_price' => '1,000,000',
                'discount' => '0',
                'payments' => [
                    ['method' => 'cash', 'amount' => '300,000', 'reference' => 'CASH-1'],
                    ['method' => 'check', 'amount' => '200,000', 'reference' => 'CHQ-77'],
                ],
            ])
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('sale_customer_id', $customer->id);

        $this->assertDatabaseHas('sales', [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'payment_method' => 'mixed',
            'payment_status' => 'partial',
        ]);

        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('payments', ['method' => 'check', 'amount' => 200000, 'reference' => 'CHQ-77']);
        $this->assertDatabaseHas('cars', ['id' => $car->id, 'status' => 'sold']);

        $data = app(InvoicePdf::class)->viewData(Sale::firstOrFail());
        $this->assertFalse($data['paidInFull']);
        $this->assertNull($data['stamp']);
    }

    public function test_payments_cannot_exceed_the_invoice_total(): void
    {
        $admin = $this->admin();
        $car = $this->car();
        Customer::create([
            'full_name' => 'Overpay Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.sales.create'))
            ->post(route('admin.sales.store'), [
                'car_id' => $car->id,
                'national_id' => '034567891',
                'sale_price' => '100,000',
                'payments' => [
                    ['method' => 'cash', 'amount' => '120,000'],
                ],
            ])
            ->assertRedirect(route('admin.sales.create'))
            ->assertSessionHasErrors('payments');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_returning_a_sold_car_to_available_cancels_its_sale_with_a_credit_note(): void
    {
        $admin = $this->admin();
        $car = $this->car();
        $customer = Customer::create([
            'full_name' => 'Returned Car Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
        ]);

        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'national_id' => '034567891',
            'sale_price' => '1,000,000',
            'payments' => [
                ['method' => 'cash', 'amount' => '1,000,000'],
            ],
        ])->assertRedirect(route('admin.sales.index'));

        $sale = Sale::where('car_id', $car->id)->firstOrFail();
        $this->assertSame('sold', $car->fresh()->status);

        $this->actingAs($admin)
            ->put(route('admin.cars.update', $car), [
                'brand_id' => $car->brand_id,
                'title' => $car->title,
                'year' => 2024,
                'price' => '1,000,000',
                'mileage' => 1000,
                'transmission' => 'automatic',
                'fuel_type' => 'petrol',
                'body_type' => 'sedan',
                'color' => 'Black',
                'condition' => 'used',
                'status' => 'available',
            ])
            ->assertRedirect(route('admin.cars.index'))
            ->assertSessionHas('success', __('ui.flash.car_returned_to_stock'));

        $this->assertSame('available', $car->fresh()->status);
        $this->assertSame($customer->id, $sale->customer_id);

        // Nothing is deleted: the sale is cancelled, kept for the archive,
        // its payments stay and a credit note is issued against the invoice.
        $sale->refresh();
        $this->assertSame('cancelled', $sale->status);
        $this->assertNotNull($sale->cancelled_at);
        $this->assertDatabaseHas('payments', ['sale_id' => $sale->id]);

        $creditNote = $sale->documents()->where('type', 'credit_note')->first();
        $this->assertNotNull($creditNote);
        $this->assertNotNull($creditNote->parent_id);
        $this->assertSame('not_required', $creditNote->allocation_status);
        $this->assertSame('issued', $creditNote->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CANCEL',
            'table_name' => 'sales',
            'record_id' => $sale->id,
            'user_name' => $admin->name,
        ]);
    }

    public function test_activity_page_shows_structured_sale_entries_for_admins_only(): void
    {
        $admin = $this->admin();
        $car = $this->car();
        $customer = Customer::create([
            'full_name' => 'Activity Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
        ]);

        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'national_id' => '034567891',
            'sale_price' => '1,000,000',
            'payments' => [
                ['method' => 'cash', 'amount' => '1,000,000'],
            ],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'SALE',
            'table_name' => 'sales',
            'user_name' => $admin->name,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.activity.heading'))
            ->assertSee($admin->name)
            ->assertSee('Sale INV-');

        $staff = User::factory()->create([
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->get(route('admin.activity.index'))
            ->assertForbidden();
    }

    public function test_successful_login_is_recorded_in_the_activity_log(): void
    {
        $admin = $this->admin(['email' => 'activity.login@example.com']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'LOGIN',
            'table_name' => 'users',
        ]);

        $log = AuditLog::where('action', 'LOGIN')->firstOrFail();

        $this->assertSame($admin->email, $log->new_values['email']);
        $this->assertSame($admin->name, $log->user_name);
        $this->assertNotNull($log->ip_address);
    }

    public function test_removing_a_sale_payment_asks_for_confirmation_in_both_languages(): void
    {
        $admin = $this->admin();
        $this->car();

        foreach (['he', 'ar'] as $locale) {
            $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.sales.create'))
                ->assertOk()
                ->assertSee('const confirmDeletePayment = '.json_encode(__('ui.admin.sales.confirm_delete_payment', [], $locale), 15), false)
                ->assertSee('window.confirm(confirmDeletePayment)', false);
        }
    }
}
