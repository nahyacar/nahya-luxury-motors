<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Payment;
use App\Models\Sale;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\SaleThankYou;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaleService
{
    public function __construct(private DocumentIssuer $documents) {}

    /**
     * Create a sale through the sp_create_sale stored procedure, then issue
     * the legal documents in the same database transaction.
     * The procedure validates car availability, generates the internal sale
     * reference, records the payments and marks the car as sold.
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

        $sale = DB::transaction(function () use ($arguments, $data, $userId) {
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

            $sale = Sale::with(['car.brand', 'customer', 'user', 'payments'])->findOrFail($saleId);

            $requestedTrack = $data['vat_track'] ?? null;
            $isExemptDealer = showroom_business_type() === 'exempt';

            if ($isExemptDealer) {
                $track = 'exempt';
            } elseif (in_array($requestedTrack, ['standard', 'margin'], true)) {
                $track = $requestedTrack;
            } elseif ($requestedTrack === null || $requestedTrack === '') {
                $track = $sale->car?->purchased_from === 'private' && $sale->car?->cost_price !== null
                    ? 'margin'
                    : 'standard';
            } else {
                $track = 'standard';
            }

            $purchasePrice = $track === 'margin'
                ? (isset($data['purchase_price']) && $data['purchase_price'] !== ''
                    ? round((float) $data['purchase_price'], 2)
                    : ($sale->car?->cost_price !== null ? round((float) $sale->car->cost_price, 2) : null))
                : null;

            if ($track === 'margin' && $purchasePrice === null) {
                throw ValidationException::withMessages([
                    'purchase_price' => __('ui.admin.sales.purchase_price_required'),
                ]);
            }

            $sale->forceFill([
                'vat_track' => $track,
                'purchase_price' => $purchasePrice,
            ])->save();

            $customer = $sale->customer;
            $customerType = ($data['customer_type'] ?? ($customer?->isBusiness() ? 'business' : 'private')) === 'business'
                ? 'business'
                : 'private';

            if ($customer) {
                $updates = ['entity_type' => $customerType];

                if ($customerType === 'business') {
                    $businessNumber = preg_replace(
                        '/\D+/',
                        '',
                        to_western_digits((string) ($data['business_number'] ?? $customer->business_number ?? ''))
                    );

                    $businessName = trim((string) ($data['business_name'] ?? '')) ?: trim((string) $customer->business_name);

                    if ($businessName === '' || $businessNumber === '') {
                        throw ValidationException::withMessages([
                            'business_name' => __('ui.admin.sales.business_details_required'),
                        ]);
                    }

                    $updates['business_name'] = $businessName;
                    $updates['business_number'] = $businessNumber;
                }

                $customer->forceFill($updates)->save();
            }

            $this->documents->issueForSale($sale, [
                'vat_track' => $track,
                'purchase_price' => $purchasePrice,
                'allocation_number' => $data['allocation_number'] ?? null,
                'customer_type' => $customerType,
                'business_name' => $data['business_name'] ?? null,
                'business_number' => $data['business_number'] ?? null,
            ], $userId);

            return Sale::with(['car.brand', 'customer', 'user', 'payments.receipt', 'documents'])
                ->findOrFail($saleId);
        });

        $this->sendThankYou($sale);

        return $sale;
    }

    /**
     * Record a later payment on an existing sale and issue its numbered
     * receipt. The original invoice is never altered; once the sale is fully
     * paid the invoice PDF shows the "שולם" stamp automatically.
     */
    public function addPayment(Sale $sale, array $data, ?int $userId): Payment
    {
        set_audit_context($userId);

        $payment = DB::transaction(function () use ($sale, $data, $userId) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'amount' => __('ui.admin.sales.payment_cancelled_sale'),
                ]);
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            $total = round((float) $sale->total_amount, 2);
            $paid = round((float) $sale->payments()->sum('amount'), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('ui.admin.sales.payment_amount_invalid'),
                ]);
            }

            if ($paid + $amount > $total + 0.01) {
                throw ValidationException::withMessages([
                    'amount' => __('ui.admin.sales.payment_exceeds_remaining'),
                ]);
            }

            $method = (string) ($data['method'] ?? 'cash');
            $payment = Payment::create([
                'sale_id' => $sale->id,
                'amount' => $amount,
                'method' => $method,
                'reference' => filled($data['reference'] ?? null) ? (string) $data['reference'] : null,
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            $methods = $sale->payments()->pluck('method')->push($method)->unique()->values();
            $newPaid = round($paid + $amount, 2);
            $status = $newPaid + 0.009 >= $total ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending');

            $sale->forceFill([
                'payment_method' => $methods->count() > 1 ? 'mixed' : $methods->first(),
                'payment_status' => $status,
            ])->save();

            $sale->load(['car.brand', 'customer', 'payments']);
            $this->documents->issueReceipt($sale, $payment, $userId);

            return $payment->fresh(['receipt']);
        });

        ActivityLogger::log(
            'CREATE',
            'payments',
            $payment->id,
            null,
            $payment->only(['sale_id', 'amount', 'method', 'reference']),
            'ui.activity.descriptions.payment_recorded',
            ['invoice' => $sale->invoice_no, 'amount' => money($payment->amount)],
        );

        return $payment;
    }

    /**
     * Cancel a sale: issue a credit note against its invoice and return the
     * car to available stock. Nothing is deleted, so numbering stays intact.
     */
    public function cancelSale(Sale $sale, string $reason, ?int $userId): Document
    {
        set_audit_context($userId);

        return DB::transaction(function () use ($sale, $reason, $userId) {
            $sale = Sale::with('car')->lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === 'cancelled') {
                return $sale->documents()
                    ->where('type', Document::TYPE_CREDIT_NOTE)
                    ->latest('id')
                    ->firstOrFail();
            }

            $note = $this->documents->creditNote($sale, $reason, $userId);

            $car = $sale->car;

            if ($car && $car->status === 'sold') {
                $car->forceFill(['status' => 'available'])->save();
            }

            ActivityLogger::log(
                'CANCEL',
                'sales',
                $sale->id,
                ['status' => 'completed'],
                ['status' => 'cancelled', 'invoice_no' => $sale->invoice_no, 'credit_note' => $note->number_display],
                'ui.activity.descriptions.sale_cancelled',
                ['invoice' => $sale->invoice_no, 'car' => $car?->title ?? ''],
            );

            return $note;
        });
    }

    /**
     * Send the thank-you email and SMS without ever breaking the sale itself.
     */
    public function sendThankYou(Sale $sale): void
    {
        $customer = $sale->customer;

        if (! $customer) {
            return;
        }

        foreach ([['mail'], [SmsChannel::class]] as $channels) {
            try {
                $customer->notify(new SaleThankYou($sale, $channels));
            } catch (Throwable $e) {
                Log::warning('Sale thank-you message failed', [
                    'sale_id' => $sale->id,
                    'channel' => $channels[0],
                    'error' => $e->getMessage(),
                ]);
            }
        }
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
