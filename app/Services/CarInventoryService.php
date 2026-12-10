<?php

namespace App\Services;

use App\Models\Car;

class CarInventoryService
{
    /**
     * When a sold car is switched back to "available", the sale that took it
     * out of stock is removed so the car returns to inventory cleanly.
     * Linked payments are removed by the payments foreign key.
     */
    public function releaseBackToStock(Car $car, ?string $newStatus): int
    {
        if ($car->status !== 'sold' || $newStatus !== 'available') {
            return 0;
        }

        $sales = $car->sales()->get();

        foreach ($sales as $sale) {
            ActivityLogger::log(
                'DELETE',
                'sales',
                $sale->id,
                $sale->only(['invoice_no', 'car_id', 'customer_id', 'total_amount', 'sale_date']),
                null,
                'ui.activity.descriptions.sale_deleted',
                ['invoice' => $sale->invoice_no, 'car' => $car->title],
            );

            $sale->delete();
        }

        return $sales->count();
    }
}
