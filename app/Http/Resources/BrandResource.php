<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_he' => $this->name_he,
            'display_name' => $this->display_name,
            'slug' => $this->slug,
            'country' => $this->country,
            'cars_count' => $this->whenCounted('cars'),
            'models' => $this->whenLoaded('carModels', fn () => $this->carModels->map(fn ($model) => [
                'id' => $model->id,
                'name' => $model->name,
                'name_he' => $model->name_he,
                'display_name' => $model->display_name,
                'body_type' => $model->body_type,
            ])),
        ];
    }
}
