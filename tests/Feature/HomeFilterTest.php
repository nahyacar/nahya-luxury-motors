<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeFilterTest extends TestCase
{
    use RefreshDatabase;

    private int $stockCounter = 0;

    private function makeBrand(string $name = 'Toyota', ?string $nameHe = null): Brand
    {
        return Brand::create([
            'name' => $name,
            'name_he' => $nameHe,
            'slug' => str($name)->slug()->toString(),
        ]);
    }

    private function makeCar(Brand $brand, array $overrides = []): Car
    {
        return Car::create(array_merge([
            'brand_id' => $brand->id,
            'stock_no' => 'STOCK-'.(++$this->stockCounter),
            'title' => 'Toyota Corolla 2022',
            'year' => 2022,
            'price' => 120000,
            'mileage' => 25000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'White',
            'condition' => 'used',
            'status' => 'available',
            'is_featured' => false,
        ], $overrides));
    }

    public function test_home_page_renders_the_inventory_filter_in_hebrew(): void
    {
        $brand = $this->makeBrand('Toyota', 'טויוטה');
        $this->makeCar($brand);

        $response = $this->get('/?locale=he');

        $response->assertOk()
            ->assertSee('class="filter-bar inventory-filter"', false)
            ->assertSee('name="search"', false)
            ->assertSee('name="brand_id"', false)
            ->assertSee('name="body_type"', false)
            ->assertSee('name="max_price"', false)
            ->assertSee('name="sort"', false)
            ->assertSee(__('ui.home.search', [], 'he'))
            ->assertSee(__('ui.home.search_placeholder', [], 'he'))
            ->assertSee(__('ui.home.brand', [], 'he'))
            ->assertSee(__('ui.home.all_brands', [], 'he'))
            ->assertSee(__('ui.home.body', [], 'he'))
            ->assertSee(__('ui.home.max_price', [], 'he'))
            ->assertSee(__('ui.home.sort', [], 'he'))
            ->assertSee(__('ui.home.apply', [], 'he'))
            ->assertSee(__('ui.common.reset', [], 'he'));
    }

    public function test_the_home_filter_is_localized_in_arabic(): void
    {
        $brand = $this->makeBrand('Toyota', 'טויוטה');
        $this->makeCar($brand);

        $response = $this->get('/?locale=ar');

        $response->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('ui.home.search_placeholder', [], 'ar'))
            ->assertSee(__('ui.home.all_brands', [], 'ar'))
            ->assertSee(__('ui.home.body', [], 'ar'))
            ->assertSee(__('ui.home.max_price', [], 'ar'))
            ->assertSee(__('ui.home.sort', [], 'ar'))
            ->assertSee(__('ui.home.apply', [], 'ar'))
            ->assertSee(__('ui.common.reset', [], 'ar'));
    }

    public function test_home_search_matches_title_stock_number_brand_and_model(): void
    {
        $toyota = $this->makeBrand('Toyota', 'טויוטה');
        $bmw = $this->makeBrand('BMW', 'ב.מ.וו');

        $corolla = CarModel::create([
            'brand_id' => $toyota->id,
            'name' => 'Corolla',
            'name_he' => 'קורולה',
        ]);

        $this->makeCar($toyota, [
            'car_model_id' => $corolla->id,
            'stock_no' => 'STOCK-ALPHA-1',
            'title' => 'Toyota Corolla Executive',
        ]);
        $this->makeCar($bmw, [
            'stock_no' => 'STOCK-BETA-2',
            'title' => 'BMW X5 Premium',
        ]);

        $this->get('/?search=Corolla')
            ->assertOk()
            ->assertSee('Toyota Corolla Executive')
            ->assertDontSee('BMW X5 Premium');

        $this->get('/?search=STOCK-BETA-2')
            ->assertOk()
            ->assertSee('BMW X5 Premium')
            ->assertDontSee('Toyota Corolla Executive');

        $this->get('/?search=BMW')
            ->assertOk()
            ->assertSee('BMW X5 Premium')
            ->assertDontSee('Toyota Corolla Executive');

        $this->get('/?search='.urlencode('קורולה'))
            ->assertOk()
            ->assertSee('Toyota Corolla Executive')
            ->assertDontSee('BMW X5 Premium');
    }

    public function test_home_filter_combines_brand_body_type_max_price_and_sort(): void
    {
        $toyota = $this->makeBrand('Toyota', 'טויוטה');
        $bmw = $this->makeBrand('BMW', 'ב.מ.וו');

        $cheapSedan = $this->makeCar($toyota, [
            'title' => 'Toyota Sedan Affordable',
            'body_type' => 'sedan',
            'price' => 90000,
        ]);
        $expensiveSedan = $this->makeCar($toyota, [
            'title' => 'Toyota Sedan Expensive',
            'body_type' => 'sedan',
            'price' => 180000,
        ]);
        $suv = $this->makeCar($toyota, [
            'title' => 'Toyota SUV Offroader',
            'body_type' => 'suv',
            'price' => 110000,
        ]);
        $this->makeCar($bmw, [
            'title' => 'BMW Sedan Rival',
            'body_type' => 'sedan',
            'price' => 95000,
        ]);

        $response = $this->get('/?'.http_build_query([
            'brand_id' => $toyota->id,
            'body_type' => 'sedan',
            'max_price' => '120,000',
            'sort' => 'price_asc',
        ]));

        $response->assertOk()
            ->assertSee('Toyota Sedan Affordable')
            ->assertDontSee('Toyota Sedan Expensive')
            ->assertDontSee('Toyota SUV Offroader')
            ->assertDontSee('BMW Sedan Rival')
            ->assertSee('value="120000"', false)
            ->assertSee('value="price_asc" selected', false)
            ->assertSee('value="sedan" selected', false);

        $this->assertSame(90000.0, (float) $cheapSedan->price);
        $this->assertSame(180000.0, (float) $expensiveSedan->price);
        $this->assertSame(110000.0, (float) $suv->price);
    }

    public function test_home_filter_excludes_sold_cars_and_shows_empty_state_when_nothing_matches(): void
    {
        $brand = $this->makeBrand('Toyota', 'טויוטה');
        $this->makeCar($brand, [
            'title' => 'Available Camry Hybrid',
            'status' => 'available',
        ]);
        $this->makeCar($brand, [
            'title' => 'Sold Camry Hybrid',
            'status' => 'sold',
        ]);

        $this->get('/?search=Camry')
            ->assertOk()
            ->assertSee('Available Camry Hybrid')
            ->assertDontSee('Sold Camry Hybrid');

        $this->get('/?search=NoSuchVehicle')
            ->assertOk()
            ->assertSee(__('ui.home.empty_title', [], 'he'))
            ->assertSee(__('ui.home.empty_text', [], 'he'))
            ->assertSee('value="NoSuchVehicle"', false)
            ->assertSee(route('home').'#cars', false);
    }

    public function test_home_filter_pagination_preserves_query_string(): void
    {
        $brand = $this->makeBrand('Toyota', 'טויוטה');

        for ($i = 1; $i <= 10; $i++) {
            $this->makeCar($brand, [
                'title' => 'Camry Unit '.$i,
                'status' => 'available',
            ]);
        }

        $response = $this->get('/?search=Camry&sort=price_asc');

        $response->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('search=Camry', false)
            ->assertSee('sort=price_asc', false);
    }
}
