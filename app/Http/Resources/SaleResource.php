<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_no' => $this->invoice_no,
            'car' => $this->whenLoaded('car', fn () => $this->car?->title),
            'car_id' => $this->car_id,
            'stock_no' => $this->whenLoaded('car', fn () => $this->car?->stock_no),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer?->full_name),
            'customer_id' => $this->customer_id,
            'sold_by' => $this->whenLoaded('user', fn () => $this->user?->name),
            'sale_price' => (float) $this->sale_price,
            'discount' => (float) $this->discount,
            'total_amount' => (float) $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'sale_date' => $this->sale_date?->toDateString(),
            'notes' => $this->notes,
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ])),
        ];
    }
}
