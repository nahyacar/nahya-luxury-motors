<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Car;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function finance()
    {
        return view('public.finance');
    }

    public function accessibility()
    {
        return view('public.accessibility');
    }

    public function privacy()
    {
        return view('public.legal', ['page' => 'privacy']);
    }

    public function terms()
    {
        return view('public.legal', ['page' => 'terms']);
    }

    public function index(Request $request)
    {
        $filters = $request->only([
            'brand_id', 'body_type', 'transmission', 'fuel_type', 'condition',
            'year_from', 'year_to', 'min_price', 'max_price', 'search', 'sort',
        ]);
        $filters['min_price'] = parse_number($filters['min_price'] ?? null);
        $filters['max_price'] = parse_number($filters['max_price'] ?? null);
        $filters['search'] = trim((string) ($filters['search'] ?? '')) ?: null;
        $filters['status'] = 'available';

        $cars = Car::with(['brand', 'carModel', 'images'])
            ->filter($filters)
            ->sortBy($request->query('sort'))
            ->paginate(9)
            ->withQueryString();

        $brands = Brand::query()
            ->whereHas('cars', fn ($query) => $query->where('status', 'available'))
            ->orderBy('name')
            ->get();

        $bodyTypes = footer_car_categories();

        $featuredBrands = Brand::query()
            ->withCount(['cars as available_cars_count' => fn ($query) => $query->where('status', 'available')])
            ->whereHas('cars', fn ($query) => $query->where('status', 'available'))
            ->orderByDesc('available_cars_count')
            ->orderBy('name')
            ->take(10)
            ->get();

        $stats = [
            'available' => Car::where('status', 'available')->count(),
        ];

        return view('public.home', compact('cars', 'brands', 'bodyTypes', 'featuredBrands', 'stats', 'filters'));
    }

    public function show(Car $car)
    {
        $car->load(['brand', 'carModel', 'images']);

        $similar = Car::with(['brand', 'images'])
            ->available()
            ->where('brand_id', $car->brand_id)
            ->where('id', '!=', $car->id)
            ->take(3)
            ->get();

        return view('public.show', compact('car', 'similar'));
    }
}
