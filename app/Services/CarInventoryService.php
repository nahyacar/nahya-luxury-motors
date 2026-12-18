<?php

namespace App\Services;

use App\Models\Car;

class CarInventoryService
{
    public function __construct(private DocumentIssuer $documents) {}

    /**
     * When a sold car is switched back to "available", the sale is cancelled
     * rather than deleted: a credit note is issued against the tax invoice,
     * and every issued document stays in place so numbering and retention
     * remain intact. The car returns to available inventory.
     */
    public function releaseBackToStock(Car $car, ?string $newStatus): int
    {
        if ($car->status !== 'sold' || $newStatus !== 'available') {
            return 0;
        }

        $sales = $car->sales()->where('status', '!=', 'cancelled')->get();
        $count = 0;

        foreach ($sales as $sale) {
            $this->documents->creditNote($sale, __('ui.documents.cancel_reason_stock_return', [], 'he'), auth()->id());

            ActivityLogger::log(
                'CANCEL',
                'sales',
                $sale->id,
                ['status' => 'completed'],
                ['status' => 'cancelled', 'invoice_no' => $sale->invoice_no],
                'ui.activity.descriptions.sale_cancelled',
                ['invoice' => $sale->invoice_no, 'car' => $car->title],
            );

            $count++;
        }

        return $count;
    }
}
