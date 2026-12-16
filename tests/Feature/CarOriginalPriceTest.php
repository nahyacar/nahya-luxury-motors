<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarOriginalPriceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Price Admin',
            'email' => 'price.admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function payload(Brand $brand, array $overrides = []): array
    {
        return array_merge([
            'brand_id' => $brand->id,
            'title' => 'Mercedes-Benz S 580',
            'year' => 2024,
            'price' => '185,000',
            'original_price' => '195,000',
            'mileage' => '12,000',
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ], $overrides);
    }

    public function test_admin_can_set_original_price_and_it_appears_struck_through(): void
    {
        $brand = Brand::create(['name' => 'Mercedes-Benz', 'slug' => 'mercedes-benz', 'country' => 'Germany']);

        $this->actingAs($this->admin())
            ->post(route('admin.cars.store'), $this->payload($brand))
            ->assertRedirect(route('admin.cars.index'))
            ->assertSessionHasNoErrors();

        $car = Car::where('title', 'Mercedes-Benz S 580')->firstOrFail();

        $this->assertSame('185000.00', $car->price);
        $this->assertSame('195000.00', $car->original_price);
        $this->assertTrue($car->hasDiscount());

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('class="price-value">₪185,000</span>', false)
            ->assertSee('class="price-original">₪195,000</span>', false);

        $this->get(route('cars.show', $car).'?locale=ar')
            ->assertOk()
            ->assertSee('class="price">₪185,000</span>', false)
            ->assertSee('class="price-original">₪195,000</span>', false);
    }

    public function test_car_without_discount_does_not_show_original_price(): void
    {
        $brand = Brand::create(['name' => 'Audi', 'slug' => 'audi', 'country' => 'Germany']);

        Car::create([
            'brand_id' => $brand->id,
            'stock_no' => 'PRICE-1',
            'title' => 'Audi A6',
            'year' => 2024,
            'price' => 250000,
            'original_price' => null,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'White',
            'condition' => 'used',
            'status' => 'available',
        ]);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('class="price-value">₪250,000</span>', false)
            ->assertDontSee('price-original', false);
    }

    public function test_original_price_must_be_greater_than_the_current_price(): void
    {
        $brand = Brand::create(['name' => 'BMW', 'slug' => 'bmw', 'country' => 'Germany']);

        $this->actingAs($this->admin())
            ->from(route('admin.cars.create'))
            ->post(route('admin.cars.store'), $this->payload($brand, ['original_price' => '180,000']))
            ->assertRedirect(route('admin.cars.create'))
            ->assertSessionHasErrors('original_price');

        $this->assertDatabaseMissing('cars', ['title' => 'Mercedes-Benz S 580']);
    }
}
