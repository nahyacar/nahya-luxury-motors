<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarGalleryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Gallery Admin',
            'email' => 'gallery@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function car(array $overrides = []): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'GalleryBrand'],
            ['slug' => 'gallerybrand', 'country' => 'Germany']
        );
        $model = CarModel::firstOrCreate(
            ['brand_id' => $brand->id, 'name' => 'GalleryModel']
        );

        return Car::create(array_merge([
            'brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'stock_no' => 'NLM-G'.str_pad((string) (Car::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT),
            'title' => 'Gallery Car',
            'year' => 2024,
            'price' => 250000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ], $overrides));
    }

    private function image(Car $car, string $path, bool $primary = false, int $order = 1): CarImage
    {
        return $car->images()->create([
            'path' => $path,
            'is_primary' => $primary,
            'sort_order' => $order,
        ]);
    }

    public function test_public_detail_page_displays_every_photo(): void
    {
        $car = $this->car();
        $this->image($car, 'cars/first.jpg', true, 1);
        $this->image($car, 'cars/second.jpg', false, 2);

        $this->get(route('cars.show', $car))
            ->assertOk()
            ->assertSee(asset('storage/cars/first.jpg'), false)
            ->assertSee(asset('storage/cars/second.jpg'), false)
            ->assertSee('gallery-thumb', false)
            ->assertSee('gallery-counter', false);
    }

    public function test_gallery_arrows_follow_the_reading_direction(): void
    {
        $car = $this->car();
        $this->image($car, 'cars/first.jpg', true, 1);
        $this->image($car, 'cars/second.jpg', false, 2);

        $arabic = $this->get(route('cars.show', $car).'?locale=ar')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/gallery-nav-prev[^>]*>\s*<svg[^>]*>.*?<path d="M9 6l6 6-6 6"/s', $arabic);
        $this->assertMatchesRegularExpression('/gallery-nav-next[^>]*>\s*<svg[^>]*>.*?<path d="M15 6l-6 6 6 6"/s', $arabic);

        $hebrew = $this->get(route('cars.show', $car).'?locale=he')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/gallery-nav-prev[^>]*>\s*<svg[^>]*>.*?<path d="M9 6l6 6-6 6"/s', $hebrew);
        $this->assertMatchesRegularExpression('/gallery-nav-next[^>]*>\s*<svg[^>]*>.*?<path d="M15 6l-6 6 6 6"/s', $hebrew);
        $this->assertStringContainsString('class="gallery-nav gallery-nav-prev"', $hebrew);

        $home = $this->get('/?locale=ar')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/car-gal-arrow prev[^>]*>\s*<svg[^>]*>.*?<path d="M9 6l6 6-6 6"/s', $home);
        $this->assertMatchesRegularExpression('/car-gal-arrow next[^>]*>\s*<svg[^>]*>.*?<path d="M15 6l-6 6 6 6"/s', $home);
    }

    public function test_admin_can_upload_multiple_photos_at_once(): void
    {
        Storage::fake('public');
        $brand = Brand::create(['name' => 'UploadBrand', 'slug' => 'uploadbrand']);
        $model = CarModel::create(['brand_id' => $brand->id, 'name' => 'UploadModel']);

        $response = $this->actingAs($this->admin())->post(route('admin.cars.store'), [
            'brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'title' => 'Uploaded Car',
            'year' => 2025,
            'price' => 300000,
            'mileage' => 50,
            'transmission' => 'automatic',
            'fuel_type' => 'hybrid',
            'body_type' => 'suv',
            'color' => 'White',
            'condition' => 'new',
            'status' => 'available',
            'images' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('rear.jpg'),
                UploadedFile::fake()->image('interior.jpg'),
            ],
        ]);

        $response->assertRedirect(route('admin.cars.index'));

        $car = Car::where('title', 'Uploaded Car')->firstOrFail();

        $this->assertCount(3, $car->images);
        $this->assertSame(1, $car->images->where('is_primary', true)->count());
        $this->assertTrue($car->images->first()->is_primary);

        foreach ($car->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_car_form_accumulates_multiple_photo_selections_before_saving(): void
    {
        $car = $this->car();

        $this->actingAs($this->admin())
            ->get(route('admin.cars.edit', $car))
            ->assertOk()
            ->assertSee('id="car-images-input"', false)
            ->assertSee('name="images[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('id="car-images-count"', false)
            ->assertSee('data-preview-remove', false)
            ->assertSee('data-preview-count', false);
    }

    public function test_deleting_the_primary_photo_promotes_the_next_one(): void
    {
        $car = $this->car();
        $first = $this->image($car, 'cars/first.jpg', true, 1);
        $second = $this->image($car, 'cars/second.jpg', false, 2);

        $this->actingAs($this->admin())
            ->delete(route('admin.cars.images.destroy', [$car, $first]))
            ->assertRedirect();

        $this->assertDatabaseMissing('car_images', ['id' => $first->id]);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_admin_can_set_a_new_primary_photo(): void
    {
        $car = $this->car();
        $first = $this->image($car, 'cars/first.jpg', true, 1);
        $second = $this->image($car, 'cars/second.jpg', false, 2);

        $this->actingAs($this->admin())
            ->patch(route('admin.cars.images.primary', [$car, $second]))
            ->assertRedirect();

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, $car->images()->where('is_primary', true)->count());
    }

    public function test_admin_can_reorder_photos(): void
    {
        $car = $this->car();
        $first = $this->image($car, 'cars/first.jpg', true, 1);
        $second = $this->image($car, 'cars/second.jpg', false, 2);
        $third = $this->image($car, 'cars/third.jpg', false, 3);

        $this->actingAs($this->admin())
            ->patch(route('admin.cars.images.move', [$car, $third]), ['direction' => 'previous'])
            ->assertRedirect();

        $this->assertSame([$first->id, $third->id, $second->id], $car->images()->orderBy('sort_order')->pluck('id')->all());
        $this->assertSame($first->id, $car->images()->orderBy('sort_order')->first()->id);
        $this->assertSame(1, $first->fresh()->sort_order);
        $this->assertSame(2, $third->fresh()->sort_order);
        $this->assertSame(3, $second->fresh()->sort_order);
    }

    public function test_a_photo_from_another_car_cannot_be_managed(): void
    {
        $carA = $this->car();
        $carB = $this->car(['stock_no' => 'NLM-G9999']);
        $foreign = $this->image($carB, 'cars/foreign.jpg', true, 1);

        $this->actingAs($this->admin())
            ->delete(route('admin.cars.images.destroy', [$carA, $foreign]))
            ->assertNotFound();

        $this->assertDatabaseHas('car_images', ['id' => $foreign->id]);
    }

    public function test_uploading_more_than_ten_photos_is_rejected(): void
    {
        Storage::fake('public');
        $car = $this->car();

        for ($index = 1; $index <= 10; $index++) {
            $this->image($car, 'cars/existing-'.$index.'.jpg', $index === 1, $index);
        }

        $this->actingAs($this->admin())->put(route('admin.cars.update', $car), [
            'brand_id' => $car->brand_id,
            'car_model_id' => $car->car_model_id,
            'stock_no' => $car->stock_no,
            'title' => $car->title,
            'year' => $car->year,
            'price' => $car->price,
            'mileage' => $car->mileage,
            'transmission' => $car->transmission,
            'fuel_type' => $car->fuel_type,
            'body_type' => $car->body_type,
            'color' => $car->color,
            'condition' => $car->condition,
            'status' => $car->status,
            'images' => [UploadedFile::fake()->image('extra.jpg')],
        ])->assertSessionHasErrors('images');

        $this->assertCount(10, $car->fresh()->images);
    }
}
