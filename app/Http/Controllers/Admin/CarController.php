<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use App\Services\ActivityLogger;
use App\Services\CarInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CarController extends Controller
{
    public function __construct(private CarInventoryService $inventory) {}

    public function index(Request $request)
    {
        $cars = Car::with(['brand', 'carModel', 'primaryImage'])
            ->when($request->query('search'), fn ($q, $v) => $q->search($v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('brand_id'), fn ($q, $v) => $q->where('brand_id', $v))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $brands = Brand::orderBy('name')->get();

        return view('admin.cars.index', compact('cars', 'brands'));
    }

    public function create()
    {
        $brands = Brand::with('carModels')->orderBy('name')->get();

        return view('admin.cars.form', [
            'car' => new Car(['status' => 'available', 'condition' => 'used', 'seats' => 5]),
            'catalog' => $this->catalog($brands),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($this->exceedsImageLimit($request)) {
            return back()->withInput()->withErrors(['images' => __('ui.flash.image_limit')]);
        }

        $data['created_by'] = $request->user()->id;
        $data['stock_no'] = $data['stock_no'] ?? $this->nextStockNo();

        set_audit_context($request->user()->id);
        $car = Car::create($data);

        ActivityLogger::log(
            'CREATE',
            'cars',
            $car->id,
            null,
            $car->only(['stock_no', 'license_plate', 'title', 'price', 'original_price', 'status']),
            'ui.activity.descriptions.car_created', ['car' => $car->title],
        );

        $this->storeImages($request, $car);

        return redirect()->route('admin.cars.index')->with('success', __('ui.flash.car_created'));
    }

    public function edit(Car $car)
    {
        $brands = Brand::with('carModels')->orderBy('name')->get();

        return view('admin.cars.form', [
            'car' => $car->load('images'),
            'catalog' => $this->catalog($brands),
        ]);
    }

    public function update(Request $request, Car $car)
    {
        $data = $this->validated($request, $car->id);

        $old = $car->only(['stock_no', 'license_plate', 'title', 'price', 'original_price', 'cost_price', 'mileage', 'status']);

        if ($this->exceedsImageLimit($request, $car)) {
            return back()->withInput()->withErrors(['images' => __('ui.flash.image_limit')]);
        }

        set_audit_context($request->user()->id);

        $removedSales = DB::transaction(function () use ($car, $data) {
            $removed = $this->inventory->releaseBackToStock($car, $data['status']);
            $car->update($data);

            return $removed;
        });

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            $old,
            $car->only(['stock_no', 'license_plate', 'title', 'price', 'original_price', 'cost_price', 'mileage', 'status']),
            'ui.activity.descriptions.car_updated', ['car' => $car->title],
        );

        $this->storeImages($request, $car);

        $message = $removedSales > 0
            ? __('ui.flash.car_returned_to_stock')
            : __('ui.flash.car_updated');

        return redirect()->route('admin.cars.index')->with('success', $message);
    }

    public function destroy(Car $car)
    {
        if ($car->sales()->exists()) {
            return back()->with('error', __('ui.flash.car_delete_blocked'));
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

        return back()->with('success', __('ui.flash.car_deleted'));
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(collect(['price', 'original_price', 'cost_price', 'mileage', 'horsepower', 'seats'])
            ->filter(fn (string $field) => $request->filled($field))
            ->mapWithKeys(fn (string $field) => [$field => parse_number($request->input($field))])
            ->all());

        $plateInput = $request->input('license_plate');
        $normalizedPlate = normalize_license_plate(is_string($plateInput) ? $plateInput : null);

        if (filled($plateInput) && $normalizedPlate === null) {
            throw ValidationException::withMessages([
                'license_plate' => __('ui.admin.car_lookup.invalid_plate'),
            ]);
        }

        $request->merge(['license_plate' => $normalizedPlate]);

        return $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'car_model_id' => ['nullable', 'exists:car_models,id'],
            'stock_no' => ['nullable', 'string', 'max:30', 'unique:cars,stock_no'.($ignoreId ? ",{$ignoreId}" : '')],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:160'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
            'price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0', 'gt:price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'purchased_from' => ['nullable', Rule::in(['private', 'dealer', 'auction'])],
            'purchase_date' => ['nullable', 'date'],
            'purchase_invoice_no' => ['nullable', 'string', 'max:40'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'previous_owners' => ['nullable', 'integer', 'min:0', 'max:99'],
            'transmission' => ['required', 'in:automatic,manual'],
            'fuel_type' => ['required', 'in:petrol,diesel,hybrid,electric'],
            'body_type' => ['required', 'in:sedan,suv,coupe,convertible,hatchback,pickup'],
            'color' => ['required', 'string', 'max:40'],
            'engine' => ['nullable', 'string', 'max:60'],
            'horsepower' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'drivetrain' => ['nullable', 'in:4x4,4x2'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:20'],
            'condition' => ['required', 'in:new,used'],
            'status' => ['required', 'in:available,reserved,sold'],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]) + ['is_featured' => $request->boolean('is_featured')];
    }

    private function exceedsImageLimit(Request $request, ?Car $car = null): bool
    {
        if (! $request->hasFile('images')) {
            return false;
        }

        $existing = $car ? $car->images()->count() : 0;

        return $existing + count($request->file('images')) > 10;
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
        return 'NLM-'.str_pad((string) ((int) Car::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Brand and model options for the searchable pickers on the car form.
     */
    private function catalog($brands): array
    {
        return [
            'brands' => $brands->map(fn (Brand $brand) => [
                'id' => $brand->id,
                'label' => $brand->display_name,
                'search' => trim($brand->name.' '.$brand->name_he.' '.$brand->display_name),
            ])->values()->all(),
            'models' => $brands->mapWithKeys(fn (Brand $brand) => [
                (string) $brand->id => $brand->carModels->map(fn (CarModel $model) => [
                    'id' => $model->id,
                    'label' => $model->display_name,
                    'search' => trim($model->name.' '.$model->name_he.' '.$model->display_name),
                ])->values()->all(),
            ])->all(),
        ];
    }
}
