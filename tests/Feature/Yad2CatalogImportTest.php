<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use App\Services\Yad2CatalogImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Yad2CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    private string $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture = storage_path('framework/testing/yad2-'.uniqid());

        File::ensureDirectoryExists($this->fixture.'/models');

        File::put($this->fixture.'/manufacturers.json', json_encode([
            'data' => [
                'manufacturer' => [
                    ['id' => 1, 'engTitle' => 'Testmarque', 'title' => 'טסטמארק'],
                    ['id' => 2, 'engTitle' => 'Autobianchi', 'title' => 'אוטוביאנקי'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE));

        File::put($this->fixture.'/models/1.json', json_encode([
            'data' => [
                'model' => [
                    ['id' => 10, 'title' => 'קורולה'],
                    ['id' => 11, 'title' => 'Corolla Cross'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE));

        File::put($this->fixture.'/models/2.json', json_encode([
            'data' => [
                'model' => [
                    ['id' => 20, 'title' => 'A112'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE));

        File::put($this->fixture.'/model_names_en.json', json_encode([
            'קורולה' => 'Corolla',
        ], JSON_UNESCAPED_UNICODE));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->fixture);

        parent::tearDown();
    }

    public function test_catalogue_is_imported_with_english_and_hebrew_names(): void
    {
        $result = app(Yad2CatalogImporter::class)->import($this->fixture);

        $this->assertSame(['brands' => 2, 'models' => 3], $result);

        $brand = Brand::where('name', 'Testmarque')->firstOrFail();
        $this->assertSame('טסטמארק', $brand->name_he);

        $model = CarModel::where('brand_id', $brand->id)->where('name', 'Corolla')->firstOrFail();
        $this->assertSame('קורולה', $model->name_he);
        $this->assertSame('Corolla', $model->display_name);

        $latin = CarModel::where('brand_id', $brand->id)->where('name', 'Corolla Cross')->firstOrFail();
        $this->assertSame('Corolla Cross', $latin->name_he);

        $autobianchi = Brand::where('name', 'Autobianchi')->firstOrFail();
        $this->assertSame('אוטוביאנקי', $autobianchi->name_he);
        $this->assertSame('Italy', $autobianchi->country);
    }

    public function test_import_keeps_existing_cars_and_is_idempotent(): void
    {
        $brand = Brand::create(['name' => 'Testmarque', 'slug' => 'testmarque']);
        $model = CarModel::create(['brand_id' => $brand->id, 'name' => 'Legacy Model']);
        $car = Car::create([
            'brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'stock_no' => 'NLM-TEST',
            'title' => 'Existing Car',
            'year' => 2020,
            'price' => 100000,
            'mileage' => 50000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Grey',
            'condition' => 'used',
            'status' => 'available',
        ]);

        app(Yad2CatalogImporter::class)->import($this->fixture);
        app(Yad2CatalogImporter::class)->import($this->fixture);

        $this->assertSame(2, Brand::count());
        $this->assertSame(4, CarModel::count());

        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'brand_id' => $brand->id,
            'car_model_id' => $model->id,
        ]);
    }

    public function test_hebrew_interface_uses_the_hebrew_brand_name(): void
    {
        app(Yad2CatalogImporter::class)->import($this->fixture);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('לצפייה ברכבים');

        app()->setLocale('he');
        $this->assertSame('טסטמארק', Brand::where('name', 'Testmarque')->firstOrFail()->display_name);

        app()->setLocale('ar');
        $this->assertSame('Testmarque', Brand::where('name', 'Testmarque')->firstOrFail()->display_name);
    }
}
