<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandController extends ApiController
{
    public function index()
    {
        $brands = Brand::query()
            ->with('carModels')
            ->withCount('cars')
            ->orderBy('name')
            ->get();

        return $this->ok(BrandResource::collection($brands));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:brands,name'],
            'country' => ['nullable', 'string', 'max:80'],
        ]);

        $data['slug'] = Str::slug($data['name']);
        $brand = Brand::create($data);

        ActivityLogger::log(
            'CREATE',
            'brands',
            $brand->id,
            null,
            $brand->only(['name', 'country']),
            'ui.activity.descriptions.brand_created', ['brand' => $brand->name],
        );

        return $this->ok(new BrandResource($brand), 'Brand created', 201);
    }
}
