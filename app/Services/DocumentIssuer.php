<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentEvent;
use App\Models\Payment;
use App\Models\Sale;

/**
 * Issues the legal documents for a sale: tax invoice / tax invoice-receipt,
 * business invoice for exempt dealers, receipts for every payment, and a
 * credit note when a sale is cancelled. Issued documents are never edited
 * or deleted; they store snapshots of the seller, customer and car.
 */
class DocumentIssuer
{
    public function __construct(
        private TaxCalculator $tax,
        private DocumentNumberer $numbers,
    ) {}

    /**
     * Issue the primary document for a sale plus receipts for any partial
     * payments. Call inside the same transaction that created the sale.
     *
     * @param  array<string, mixed>  $options
     */
    public function issueForSale(Sale $sale, array $options = [], ?int $userId = null): Document
    {
        if (! ($options['force'] ?? false)) {
            $existing = $sale->primaryDocument();

            if ($existing) {
                return $existing;
            }
        }

        $sale->loadMissing(['car.brand', 'customer', 'user', 'payments']);

        $businessType = showroom_business_type();
        $businessNumber = showroom_business_number();
        $vatRate = showroom_vat_rate();
        $taxReady = $businessNumber !== '';

        $track = (string) ($options['vat_track'] ?? $sale->vat_track ?? Document::TRACK_STANDARD);

        if ($businessType === 'exempt' || ! $taxReady) {
            $track = $taxReady ? Document::TRACK_EXEMPT : Document::TRACK_NONE;
        } elseif (! in_array($track, [Document::TRACK_STANDARD, Document::TRACK_MARGIN], true)) {
            $track = Document::TRACK_STANDARD;
        }

        $gross = round((float) $sale->total_amount, 2);
        $purchase = $track === Document::TRACK_MARGIN
            ? (float) ($options['purchase_price'] ?? $sale->purchase_price ?? $sale->car?->cost_price ?? 0)
            : null;

        $calc = $this->tax->calculate($gross, $track, $purchase, $vatRate);

        $paid = round((float) $sale->payments->sum('amount'), 2);
        $paidInFull = $gross > 0 && $paid + 0.009 >= $gross;

        if (! $taxReady) {
            $type = Document::TYPE_SALE_CONFIRMATION;
        } elseif ($businessType === 'exempt') {
            $type = Document::TYPE_BUSINESS_INVOICE;
        } elseif ($paidInFull) {
            $type = Document::TYPE_TAX_INVOICE_RECEIPT;
        } else {
            $type = Document::TYPE_TAX_INVOICE;
        }

        $sequence = match ($type) {
            Document::TYPE_TAX_INVOICE, Document::TYPE_TAX_INVOICE_RECEIPT => 'tax_invoice',
            Document::TYPE_BUSINESS_INVOICE => 'business_invoice',
            default => 'sale_confirmation',
        };

        $year = (int) now()->year;
        $number = $this->numbers->next($sequence, $year);

        [$allocationNumber, $allocationStatus] = $this->resolveAllocation($options, $type, $track, $calc, $sale);

        $document = Document::create([
            'sale_id' => $sale->id,
            'type' => $type,
            'status' => Document::STATUS_ISSUED,
            'driver' => 'internal',
            'sequence_year' => $year,
            'number' => $number['number'],
            'number_display' => $number['display'],
            'issued_at' => now(),
            'sale_date' => $sale->sale_date ?? now()->toDateString(),
            'vat_track' => $track,
            'vat_rate' => $calc['rate'],
            'gross_total' => $calc['gross'],
            'net_total' => $calc['net'],
            'vat_amount' => $calc['vat'],
            'margin_purchase' => $calc['margin_purchase'],
            'margin_gross' => $calc['margin_gross'],
            'margin_net' => $calc['margin_net'],
            'margin_vat' => $calc['margin_vat'],
            'allocation_number' => $allocationNumber,
            'allocation_status' => $allocationStatus,
            'allocation_requested_at' => $allocationNumber ? now() : null,
            'seller_snapshot' => $this->sellerSnapshot($businessType, $businessNumber, $vatRate),
            'customer_snapshot' => $this->customerSnapshot($sale, $options),
            'car_snapshot' => $this->carSnapshot($sale),
            'notes' => $options['notes'] ?? null,
            'created_by' => $userId,
        ]);

        $this->event($document, 'issued', $userId);

        // A partial payment (or an exempt dealer invoice) is followed by a
        // numbered receipt for every payment received. A tax invoice-receipt
        // already acknowledges the payment in full, and a sale confirmation
        // is only an internal fallback while tax identity is missing.
        if (in_array($type, [
            Document::TYPE_TAX_INVOICE,
            Document::TYPE_BUSINESS_INVOICE,
        ], true) && $taxReady) {
            foreach ($sale->payments as $payment) {
                $this->issueReceipt($sale, $payment, $userId);
            }
        }

        return $document->fresh();
    }

    /**
     * Issue a receipt for one payment and link it back to the payment.
     * No legal receipt is issued while the showroom's tax identity is missing.
     */
    public function issueReceipt(Sale $sale, Payment $payment, ?int $userId = null): ?Document
    {
        if (! showroom_tax_ready()) {
            return null;
        }

        if ($payment->receipt_document_id) {
            $existing = Document::find($payment->receipt_document_id);

            if ($existing) {
                return $existing;
            }
        }

        $sale->loadMissing(['customer', 'car']);
        $gross = round((float) $payment->amount, 2);
        $year = (int) now()->year;
        $number = $this->numbers->next('receipt', $year);

        $document = Document::create([
            'sale_id' => $sale->id,
            'payment_id' => $payment->id,
            'type' => Document::TYPE_RECEIPT,
            'status' => Document::STATUS_ISSUED,
            'driver' => 'internal',
            'sequence_year' => $year,
            'number' => $number['number'],
            'number_display' => $number['display'],
            'issued_at' => $payment->paid_at ?? now(),
            'sale_date' => $sale->sale_date ?? now()->toDateString(),
            'vat_track' => Document::TRACK_NONE,
            'vat_rate' => 0,
            'gross_total' => $gross,
            'net_total' => $gross,
            'vat_amount' => 0,
            'allocation_status' => Document::ALLOCATION_NOT_REQUIRED,
            'seller_snapshot' => $this->sellerSnapshot(showroom_business_type(), showroom_business_number(), showroom_vat_rate()),
            'customer_snapshot' => $this->customerSnapshot($sale, []),
            'car_snapshot' => $this->carSnapshot($sale),
            'notes' => __('ui.documents.receipt_note', [
                'method' => __('ui.enums.payment.'.$payment->method, [], 'he'),
            ], 'he'),
            'created_by' => $userId,
        ]);

        $payment->forceFill(['receipt_document_id' => $document->id])->save();

        $this->event($document, 'issued', $userId, ['payment_id' => $payment->id]);

        return $document;
    }

    /**
     * Cancel a sale by issuing a credit note against its primary document. The
     * original documents stay in place so numbering and retention stay intact.
     */
    public function creditNote(Sale $sale, string $reason, ?int $userId = null): Document
    {
        $sale->loadMissing(['customer', 'car']);

        $existing = $sale->documents()->where('type', Document::TYPE_CREDIT_NOTE)->first();

        if ($existing) {
            return $existing;
        }

        $original = $sale->documents()
            ->whereIn('type', [
                Document::TYPE_TAX_INVOICE,
                Document::TYPE_TAX_INVOICE_RECEIPT,
                Document::TYPE_BUSINESS_INVOICE,
                Document::TYPE_SALE_CONFIRMATION,
            ])
            ->latest('id')
            ->first();

        $year = (int) now()->year;
        $number = $this->numbers->next('credit_note', $year);
        $gross = round((float) ($original?->gross_total ?? $sale->total_amount), 2);

        $document = Document::create([
            'sale_id' => $sale->id,
            'parent_id' => $original?->id,
            'type' => Document::TYPE_CREDIT_NOTE,
            'status' => Document::STATUS_ISSUED,
            'driver' => 'internal',
            'sequence_year' => $year,
            'number' => $number['number'],
            'number_display' => $number['display'],
            'issued_at' => now(),
            'sale_date' => now()->toDateString(),
            'vat_track' => $original?->vat_track ?? Document::TRACK_NONE,
            'vat_rate' => $original?->vat_rate ?? 0,
            'gross_total' => $gross,
            'net_total' => $original?->net_total ?? $gross,
            'vat_amount' => $original?->vat_amount ?? 0,
            'margin_purchase' => $original?->margin_purchase,
            'margin_gross' => $original?->margin_gross,
            'margin_net' => $original?->margin_net,
            'margin_vat' => $original?->margin_vat,
            'allocation_status' => Document::ALLOCATION_NOT_REQUIRED,
            'seller_snapshot' => $original?->seller_snapshot
                ?? $this->sellerSnapshot(showroom_business_type(), showroom_business_number(), showroom_vat_rate()),
            'customer_snapshot' => $original?->customer_snapshot ?? $this->customerSnapshot($sale, []),
            'car_snapshot' => $original?->car_snapshot ?? $this->carSnapshot($sale),
            'notes' => $reason,
            'cancel_reason' => mb_substr($reason, 0, 255),
            'created_by' => $userId,
        ]);

        if ($original) {
            $original->forceFill([
                'status' => Document::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => mb_substr($reason, 0, 255),
            ])->save();

            $this->event($original, 'cancelled', $userId, [
                'reason' => $reason,
                'credit_note' => $document->number_display,
            ]);
        }

        $sale->forceFill([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => mb_substr($reason, 0, 255),
        ])->save();

        $this->event($document, 'issued', $userId, ['cancels' => $original?->number_display]);

        return $document;
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $calc
     * @return array{0: ?string, 1: string}
     */
    private function resolveAllocation(array $options, string $type, string $track, array $calc, Sale $sale): array
    {
        $raw = preg_replace('/\D+/', '', to_western_digits((string) ($options['allocation_number'] ?? ''))) ?: null;
        $allocation = $raw ? substr($raw, 0, 9) : null;

        if ($allocation !== null) {
            return [$allocation, Document::ALLOCATION_PROVIDED];
        }

        // Allocation numbers are required for tax invoices to business
        // customers whose taxable amount exceeds the statutory threshold.
        // A margin-track buyer cannot deduct input VAT, so none is needed.
        $isBusinessCustomer = ($options['customer_type'] ?? $sale->customer?->entity_type) === 'business';
        $taxable = $track === Document::TRACK_MARGIN ? (float) ($calc['margin_gross'] ?? 0) : (float) $calc['net'];

        $required = in_array($type, [Document::TYPE_TAX_INVOICE, Document::TYPE_TAX_INVOICE_RECEIPT], true)
            && $track === Document::TRACK_STANDARD
            && $isBusinessCustomer
            && $taxable > showroom_allocation_threshold();

        return [null, $required ? Document::ALLOCATION_MISSING : Document::ALLOCATION_NOT_REQUIRED];
    }

    /**
     * @return array<string, mixed>
     */
    private function sellerSnapshot(string $businessType, string $businessNumber, float $vatRate): array
    {
        return [
            'name' => showroom_name(),
            'business_type' => $businessType,
            'business_number' => $businessNumber,
            'address' => showroom_contact('address'),
            'city' => showroom_city_name('he'),
            'phone' => showroom_contact('phone'),
            'email' => showroom_contact('email'),
            'vat_rate' => $vatRate,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function customerSnapshot(Sale $sale, array $options): array
    {
        $customer = $sale->customer;

        return [
            'entity_type' => $options['customer_type'] ?? $customer?->entity_type ?? 'private',
            'full_name' => $customer?->full_name,
            'national_id' => $customer?->national_id,
            'business_name' => $options['business_name'] ?? $customer?->business_name,
            'business_number' => $options['business_number'] ?? $customer?->business_number,
            'phone' => $customer?->phone,
            'email' => $customer?->email,
            'city' => $customer?->city,
            'address' => $customer?->address,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function carSnapshot(Sale $sale): array
    {
        $car = $sale->car;

        return [
            'title' => $car?->title,
            'brand' => $car?->brand?->name,
            'stock_no' => $car?->stock_no,
            'license_plate' => $car?->license_plate,
            'year' => $car?->year,
            'mileage' => $car?->mileage,
            'color' => $car?->color,
            'condition' => $car?->condition,
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function event(Document $document, string $event, ?int $userId, array $meta = []): void
    {
        DocumentEvent::create([
            'document_id' => $document->id,
            'event' => $event,
            'user_id' => $userId,
            'meta' => $meta ?: null,
        ]);
    }
}
