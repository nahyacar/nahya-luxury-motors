<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InquiryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'car_id' => $this->car_id,
            'car' => $this->whenLoaded('car', fn () => $this->car?->title),
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'preferred_contact_time' => $this->preferred_contact_time,
            'message' => $this->message,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
