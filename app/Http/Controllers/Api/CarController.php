<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CarResource;
use App\Models\Car;
use App\Models\CarImage;
use App\Services\ActivityLogger;
use App\Services\CarInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CarController extends ApiController
{
    public function __construct(private CarInventoryService $inventory) {}

    public function index(Request $request)
    {
        $filters = $request->only([
            'brand_id', 'car_model_id', 'status', 'body_type', 'transmission',
            'fuel_type', 'condition', 'year_from', 'year_to', 'min_price',
            'max_price', 'search',
        ]);
        $filters['min_price'] = parse_number($filters['min_price'] ?? null);
        $filters['max_price'] = parse_number($filters['max_price'] ?? null);

        if (! isset($filters['status'])) {
            $filters['status'] = 'available';
        }

        if ($filters['status'] === 'all') {
            unset($filters['status']);
        }

        $cars = Car::query()
            ->with(['brand', 'carModel', 'images'])
            ->filter($filters)
            ->sortBy($request->query('sort'))
            ->paginate((int) $request->query('per_page', 12));

        return $this->paginated($cars, CarResource::class);
    }

    public function show(Car $car)
    {
        return $this->ok(new CarResource($car->load(['brand', 'carModel', 'images'])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['stock_no'] = $data['stock_no'] ?? $this->nextStockNo();

        set_audit_context($request->user()->id);
        $car = Car::create($data);

        ActivityLogger::log(
            'CREATE',
            'cars',
            $car->id,
            null,
            $car->only(['stock_no', 'title', 'price', 'status']),
            'ui.activity.descriptions.car_created', ['car' => $car->title],
        );

        $this->storeImages($request, $car);

        return $this->ok(
            new CarResource($car->fresh()->load(['brand', 'carModel', 'images'])),
            'Car created successfully',
            201
        );
    }

    public function update(Request $request, Car $car)
    {
        $old = $car->only(['stock_no', 'title', 'price', 'cost_price', 'mileage', 'status']);
        $data = $this->validated($request, $car->id);

        set_audit_context($request->user()->id);

        $removedSales = DB::transaction(function () use ($car, $data) {
            $removed = $this->inventory->releaseBackToStock($car, $data['status'] ?? null);
            $car->update($data);

            return $removed;
        });

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            $old,
            $car->only(['stock_no', 'title', 'price', 'cost_price', 'mileage', 'status']),
            'ui.activity.descriptions.car_updated', ['car' => $car->title],
        );

        $this->storeImages($request, $car);

        return $this->ok(
            new CarResource($car->fresh()->load(['brand', 'carModel', 'images'])),
            $removedSales > 0 ? 'Car returned to stock and its sale was removed' : 'Car updated successfully'
        );
    }

    public function destroy(Request $request, Car $car)
    {
        if ($car->sales()->exists()) {
            return $this->fail('This car has sales records and cannot be deleted.', 409);
        }

        $data = $car->only(['stock_no', 'title', 'price']);
        $car->delete();

        ActivityLogger::log(
            'DELETE',
            'cars',
            $car->id,
            $data,
            null,
            'ui.activity.descriptions.car_deleted', ['car' => $data['title'] ?? ''],
        );

        return $this->ok(null, 'Car deleted successfully');
    }

    public function uploadImages(Request $request, Car $car)
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['image', 'max:5120'],
        ]);

        $this->storeImages($request, $car);

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            null,
            ['images_uploaded' => $request->file('images') ? count($request->file('images')) : 0],
            'ui.activity.descriptions.car_images_uploaded', ['car' => $car->title],
        );

        return $this->ok(
            new CarResource($car->fresh()->load(['brand', 'carModel', 'images'])),
            'Images uploaded',
            201
        );
    }

    public function destroyImage(Car $car, CarImage $image)
    {
        if ($image->car_id !== $car->id) {
            return $this->fail('Image does not belong to this car.', 404);
        }

        $image->delete();

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            ['image' => $image->id],
            null,
            'ui.activity.descriptions.car_image_deleted', ['car' => $car->title],
        );

        return $this->ok(null, 'Image deleted');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(collect(['price', 'cost_price', 'mileage', 'horsepower', 'seats'])
            ->filter(fn (string $field) => $request->filled($field))
            ->mapWithKeys(fn (string $field) => [$field => parse_number($request->input($field))])
            ->all());

        return $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'car_model_id' => ['nullable', 'exists:car_models,id'],
            'stock_no' => ['nullable', 'string', 'max:30', 'unique:cars,stock_no'.($ignoreId ? ",{$ignoreId}" : '')],
            'title' => ['required', 'string', 'max:160'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'purchased_from' => ['nullable', 'in:private,dealer,auction'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_invoice_no' => ['nullable', 'string', 'max:40'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'previous_owners' => ['nullable', 'integer', 'min:0', 'max:99'],
            'transmission' => ['nullable', 'in:automatic,manual'],
            'fuel_type' => ['nullable', 'in:petrol,diesel,hybrid,electric'],
            'body_type' => ['nullable', 'in:sedan,suv,coupe,convertible,hatchback,pickup'],
            'color' => ['nullable', 'string', 'max:40'],
            'engine' => ['nullable', 'string', 'max:60'],
            'horsepower' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'drivetrain' => ['nullable', 'in:4x4,4x2'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:20'],
            'condition' => ['nullable', 'in:new,used'],
            'status' => ['nullable', 'in:available,reserved,sold'],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:5120'],
        ]);
    }

    private function storeImages(Request $request, Car $car): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasPrimary = $car->images()->where('is_primary', true)->exists();
        $order = (int) $car->images()->max('sort_order');

        foreach ($request->file('images') as $file) {
            $path = $file->store('cars', 'public');
            $order++;

            $car->images()->create([
                'path' => $path,
                'is_primary' => ! $hasPrimary,
                'sort_order' => $order,
            ]);

            $hasPrimary = true;
        }
    }

    private function nextStockNo(): string
    {
        $next = (int) Car::withTrashed()->max('id') + 1;

        return 'NLM-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
