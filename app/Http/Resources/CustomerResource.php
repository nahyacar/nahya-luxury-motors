<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'national_id' => $this->national_id,
            'city' => $this->city,
            'address' => $this->address,
            'notes' => $this->notes,
            'sales_count' => $this->whenCounted('sales'),
            'total_spent' => $this->whenLoaded('sales', fn () => (float) $this->sales->sum('total_amount')),
            'sales' => $this->whenLoaded('sales', fn () => $this->sales->map(fn ($sale) => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'car' => $sale->car?->title,
                'total_amount' => (float) $sale->total_amount,
                'sale_date' => $sale->sale_date?->toDateString(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
