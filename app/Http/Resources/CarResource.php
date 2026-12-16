<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $primary = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

        return [
            'id' => $this->id,
            'stock_no' => $this->stock_no,
            'title' => $this->title,
            'brand' => $this->whenLoaded('brand', fn () => [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'name_he' => $this->brand->name_he,
                'display_name' => $this->brand->display_name,
            ]),
            'model' => $this->whenLoaded('carModel', fn () => $this->carModel?->display_name),
            'year' => $this->year,
            'age' => $this->age,
            'price' => (float) $this->price,
            'formatted_price' => money((float) $this->price),
            'original_price' => $this->original_price !== null ? (float) $this->original_price : null,
            'formatted_original_price' => $this->original_price !== null ? money((float) $this->original_price) : null,
            'has_discount' => $this->hasDiscount(),
            'currency' => config('app.currency.code', 'ILS'),
            'mileage' => $this->mileage,
            'previous_owners' => $this->previous_owners,
            'transmission' => $this->transmission,
            'fuel_type' => $this->fuel_type,
            'body_type' => $this->body_type,
            'color' => $this->color,
            'engine' => $this->engine,
            'horsepower' => $this->horsepower,
            'drivetrain' => $this->drivetrain,
            'seats' => $this->seats,
            'condition' => $this->condition,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'primary_image' => $primary?->url,
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $image->url,
                'is_primary' => $image->is_primary,
                'sort_order' => $image->sort_order,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
