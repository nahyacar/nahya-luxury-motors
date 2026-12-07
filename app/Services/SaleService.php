<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class SaleService
{
    /**
     * Create a sale through the sp_create_sale stored procedure.
     * The procedure validates car availability, generates the invoice number,
     * records the payment and marks the car as sold (also enforced by a trigger).
     */
    public function createSale(array $data, ?int $userId): Sale
    {
        $payments = $this->normalizePayments($data);

        set_audit_context($userId);

        $arguments = [
            $data['car_id'],
            $data['customer_id'],
            $userId,
            $data['sale_price'],
            $data['discount'] ?? 0,
            json_encode($payments, JSON_UNESCAPED_UNICODE),
            $data['notes'] ?? null,
        ];

        if (DB::connection()->getDriverName() === 'pgsql') {
            $saleId = (int) DB::selectOne(
                'SELECT sp_create_sale(?, ?, ?, ?, ?, ?, ?) AS id',
                $arguments
            )->id;
        } else {
            DB::statement(
                'CALL sp_create_sale(?, ?, ?, ?, ?, ?, ?, @new_sale_id)',
                $arguments
            );

            $saleId = (int) DB::selectOne('SELECT @new_sale_id AS id')->id;
        }

        return Sale::with(['car.brand', 'customer', 'user', 'payments'])->findOrFail($saleId);
    }

    /**
     * Build a clean payment list, falling back to the single payment method.
     *
     * @return array<int, array{method: string, amount: float, reference: ?string}>
     */
    private function normalizePayments(array $data): array
    {
        $payments = collect($data['payments'] ?? [])
            ->map(fn ($payment) => [
                'method' => (string) ($payment['method'] ?? 'cash'),
                'amount' => (float) parse_number($payment['amount'] ?? 0),
                'reference' => filled($payment['reference'] ?? null) ? (string) $payment['reference'] : null,
            ])
            ->filter(fn ($payment) => $payment['amount'] > 0)
            ->values()
            ->all();

        if ($payments !== []) {
            return $payments;
        }

        $total = max(0, (float) $data['sale_price'] - (float) ($data['discount'] ?? 0));

        if ($total <= 0) {
            return [];
        }

        return [[
            'method' => (string) ($data['payment_method'] ?? 'cash'),
            'amount' => $total,
            'reference' => null,
        ]];
    }
}
