<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function car(): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'ProfileBrand'],
            ['slug' => 'profile-brand', 'country' => 'Germany']
        );

        return Car::create([
            'brand_id' => $brand->id,
            'stock_no' => 'NLM-PRO-'.uniqid(),
            'title' => 'Profile Deal Car',
            'year' => 2024,
            'price' => 1000000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ]);
    }

    private function customer(array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'full_name' => 'Profile Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
        ], $overrides));
    }

    public function test_customer_profile_lists_deals_and_payment_breakdown(): void
    {
        $admin = $this->user('admin');
        $car = $this->car();
        $customer = $this->customer();

        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'national_id' => '034567891',
            'sale_price' => '1,000,000',
            'payments' => [
                ['method' => 'cash', 'amount' => '300,000', 'reference' => 'CASH-1'],
                ['method' => 'check', 'amount' => '200,000', 'reference' => 'CHQ-77'],
            ],
        ])->assertRedirect(route('admin.sales.index'));

        $sale = Sale::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee($customer->full_name)
            ->assertSee($sale->invoice_no)
            ->assertSee($car->title)
            ->assertSee('CHQ-77')
            ->assertSee(__('ui.enums.payment.check'))
            ->assertSee(__('ui.admin.customers.deal_payments'))
            ->assertSee(__('ui.admin.customers.summary_remaining'));
    }

    public function test_staff_can_view_customer_profile_and_guests_are_redirected(): void
    {
        $staff = $this->user('staff');
        $customer = $this->customer();

        $this->get(route('admin.customers.show', $customer))
            ->assertRedirect(route('login'));

        $this->actingAs($staff)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee($customer->full_name);
    }

    public function test_only_admins_can_update_customer_details_from_the_profile(): void
    {
        $admin = $this->user('admin');
        $staff = $this->user('staff');
        $customer = $this->customer();
        $other = $this->customer([
            'full_name' => 'Other Buyer',
            'phone' => '053-222-3344',
            'national_id' => '034567909',
        ]);

        $payload = [
            'full_name' => 'Updated Buyer',
            'phone' => '052-123-4567',
            'national_id' => '034567891',
            'email' => 'updated@example.com',
            'city' => 'Haifa',
        ];

        $this->actingAs($staff)
            ->put(route('admin.customers.update', $customer), $payload)
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), $payload)
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'full_name' => 'Updated Buyer',
            'email' => 'updated@example.com',
            'city' => 'Haifa',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'UPDATE',
            'table_name' => 'customers',
            'record_id' => $customer->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.customers.show', $customer))
            ->put(route('admin.customers.update', $customer), array_merge($payload, [
                'national_id' => $other->national_id,
            ]))
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHasErrors('national_id');
    }
}
