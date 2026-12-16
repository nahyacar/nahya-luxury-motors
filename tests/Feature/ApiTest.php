<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'username' => 'testadmin',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function car(array $overrides = []): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'TestBrand'],
            ['slug' => 'testbrand', 'country' => 'Germany']
        );
        $model = CarModel::firstOrCreate(
            ['brand_id' => $brand->id, 'name' => 'TestModel'],
            ['body_type' => 'sedan']
        );

        return Car::create(array_merge([
            'brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'stock_no' => 'NLM-TEST-'.uniqid(),
            'title' => 'Test Car',
            'year' => 2024,
            'price' => 250000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
            'drivetrain' => '4x4',
        ], $overrides));
    }

    public function test_public_can_browse_available_cars(): void
    {
        $this->car();
        $this->car(['stock_no' => 'NLM-SOLD', 'status' => 'sold']);

        $response = $this->getJson('/api/v1/cars');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.meta.total', 1);
    }

    public function test_public_can_view_car_details(): void
    {
        $car = $this->car();

        $this->getJson("/api/v1/cars/{$car->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Test Car')
            ->assertJsonPath('data.price', 250000)
            ->assertJsonPath('data.drivetrain', '4x4');
    }

    public function test_login_returns_a_token(): void
    {
        $this->admin();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);
    }

    public function test_login_with_username_returns_a_token(): void
    {
        $this->admin();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'testadmin',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user']])
            ->assertJsonPath('data.user.username', 'testadmin');
    }

    public function test_guests_cannot_manage_cars(): void
    {
        $this->postJson('/api/v1/cars', [])->assertUnauthorized();
    }

    public function test_admin_can_create_a_car(): void
    {
        Sanctum::actingAs($this->admin());
        $brand = Brand::create(['name' => 'BMW', 'slug' => 'bmw']);

        $this->postJson('/api/v1/cars', [
            'brand_id' => $brand->id,
            'title' => 'BMW 740i',
            'year' => 2024,
            'price' => 495000,
            'mileage' => 100,
            'previous_owners' => 2,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Blue',
            'condition' => 'new',
            'status' => 'available',
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'BMW 740i')
            ->assertJsonPath('data.previous_owners', 2);

        $this->assertDatabaseHas('cars', ['title' => 'BMW 740i', 'status' => 'available', 'previous_owners' => 2]);
    }

    public function test_recording_a_sale_marks_the_car_as_sold(): void
    {
        Sanctum::actingAs($this->admin());
        $car = $this->car(['price' => 300000]);
        $customer = Customer::create(['full_name' => 'Test Customer', 'phone' => '0500000000']);

        $this->postJson('/api/v1/sales', [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => 295000,
            'discount' => 5000,
            'payment_method' => 'cash',
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_amount', 290000);

        $this->assertDatabaseHas('cars', ['id' => $car->id, 'status' => 'sold']);
        $this->assertDatabaseHas('payments', ['sale_id' => 1, 'amount' => 290000]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'SALE', 'table_name' => 'sales']);
    }

    public function test_car_cannot_be_sold_twice(): void
    {
        Sanctum::actingAs($this->admin());
        $car = $this->car();
        $customer = Customer::create(['full_name' => 'Test Customer', 'phone' => '0500000000']);

        $payload = [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => 250000,
            'payment_method' => 'cash',
        ];

        $this->postJson('/api/v1/sales', $payload)->assertCreated();
        $this->postJson('/api/v1/sales', $payload)->assertStatus(422);
    }

    public function test_inquiries_record_a_lead(): void
    {
        $car = $this->car();

        $this->postJson('/api/v1/inquiries', [
            'car_id' => $car->id,
            'name' => 'Visitor One',
            'phone' => '050-111-1111',
            'preferred_contact_time' => 'evening',
            'message' => 'Is this car still available?',
        ])->assertCreated()->assertJsonPath('data.preferred_contact_time', 'evening');

        $this->assertDatabaseHas('inquiries', [
            'car_id' => $car->id,
            'name' => 'Visitor One',
            'phone' => '0501111111',
            'preferred_contact_time' => 'evening',
        ]);
    }

    public function test_inventory_report_is_served_from_a_view(): void
    {
        Sanctum::actingAs($this->admin());
        $this->car();

        $this->getJson('/api/v1/reports/inventory')
            ->assertOk()
            ->assertJsonPath('data.0.brand', 'TestBrand');
    }

    public function test_monthly_report_uses_stored_procedure(): void
    {
        Sanctum::actingAs($this->admin());
        $car = $this->car();
        $customer = Customer::create(['full_name' => 'Proc Customer', 'phone' => '0500000001']);

        $this->postJson('/api/v1/sales', [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => 100000,
            'payment_method' => 'cash',
        ])->assertCreated();

        $this->getJson('/api/v1/reports/monthly-procedure?year='.now()->year.'&month='.now()->month)
            ->assertOk()
            ->assertJsonPath('data.cars_sold', 1);
    }

    public function test_cars_can_be_filtered_by_brand(): void
    {
        $car = $this->car();
        $this->car(['stock_no' => 'NLM-OTHER']);

        $this->getJson('/api/v1/cars?brand_id='.$car->brand_id)
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2);
    }

    public function test_api_returns_shekels_and_formatted_numbers(): void
    {
        $car = $this->car();

        $this->getJson("/api/v1/cars/{$car->id}", ['Accept-Language' => 'he'])
            ->assertOk()
            ->assertJsonPath('data.formatted_price', '₪250,000')
            ->assertJsonPath('data.currency', 'ILS');
    }

    public function test_locale_query_parameter_overrides_accept_language(): void
    {
        $car = $this->car(['title' => 'Locale Test Car']);

        $this->getJson("/api/v1/cars/{$car->id}?locale=he", ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Locale Test Car');
    }

    public function test_english_accept_language_falls_back_to_hebrew(): void
    {
        $car = $this->car(['title' => 'Fallback Test Car']);

        $this->getJson("/api/v1/cars/{$car->id}", ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Fallback Test Car');
    }
}
