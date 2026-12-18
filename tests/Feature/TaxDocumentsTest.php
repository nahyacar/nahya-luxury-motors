<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Rules\BusinessNumber;
use App\Services\DocumentPdf;
use App\Services\TaxCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaxDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private int $idCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function admin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Tax Admin',
            'email' => 'tax.admin@example.com',
            'username' => 'taxadmin',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ], $overrides));
    }

    private function configureTax(array $overrides = []): void
    {
        $values = array_merge([
            'tax.business_type' => 'licensed',
            'tax.business_number' => '034567891',
            'tax.vat_rate' => '18',
            'tax.allocation_threshold' => '5000',
        ], $overrides);

        foreach ($values as $key => $value) {
            Setting::put($key, $value);
        }
    }

    private function validIsraeliId(string $eightDigits): string
    {
        for ($check = 0; $check <= 9; $check++) {
            $candidate = $eightDigits.$check;

            if (is_valid_israeli_id($candidate)) {
                return $candidate;
            }
        }

        $this->fail("No check digit found for {$eightDigits}");
    }

    private function nextId(): string
    {
        $this->idCounter++;

        return $this->validIsraeliId(str_pad((string) (20000000 + $this->idCounter), 8, '0', STR_PAD_LEFT));
    }

    private function car(array $overrides = []): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'TaxBrand'],
            ['slug' => 'tax-brand', 'country' => 'Germany']
        );

        return Car::create(array_merge([
            'brand_id' => $brand->id,
            'stock_no' => 'NLM-TAX-'.uniqid(),
            'license_plate' => 'PL-'.uniqid(),
            'title' => 'Mercedes-Benz S 580',
            'year' => 2024,
            'price' => 118000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ], $overrides));
    }

    private function customer(array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'full_name' => 'Yossi Cohen',
            'email' => 'yossi@example.com',
            'phone' => '050-123-4567',
            'national_id' => $this->nextId(),
            'city' => 'Tel Aviv',
            'address' => 'Herzl 10',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $payloadOverrides
     */
    private function completeSale(User $admin, array $carOverrides = [], array $payloadOverrides = [], ?Customer $customer = null): Sale
    {
        $car = $this->car($carOverrides);
        $customer ??= $this->customer();

        $response = $this->actingAs($admin)->post(route('admin.sales.store'), array_merge([
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'vat_track' => 'standard',
            'payments' => [
                ['method' => 'cash', 'amount' => '118,000'],
            ],
        ], $payloadOverrides));

        $response->assertRedirect(route('admin.sales.index'));
        $response->assertSessionHasNoErrors();

        return Sale::where('car_id', $car->id)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    private function renderDocumentHtml(Document $document, bool $copy = false): string
    {
        return view('admin.documents.pdf', app(DocumentPdf::class)->viewData($document, $copy))->render();
    }

    public function test_tax_calculator_splits_standard_margin_exempt_and_none(): void
    {
        $calc = app(TaxCalculator::class);

        $standard = $calc->calculate(118000, 'standard', null, 18);
        $this->assertSame('standard', $standard['track']);
        $this->assertSame(118000.0, $standard['gross']);
        $this->assertEqualsWithDelta(100000.0, $standard['net'], 0.001);
        $this->assertEqualsWithDelta(18000.0, $standard['vat'], 0.001);
        $this->assertNull($standard['margin_gross']);

        $custom = $calc->calculate(118000, 'standard', null, 17);
        $this->assertEqualsWithDelta(100854.70, $custom['net'], 0.001);
        $this->assertEqualsWithDelta(17145.30, $custom['vat'], 0.001);

        $margin = $calc->calculate(100000, 'margin', 70000, 18);
        $this->assertSame('margin', $margin['track']);
        $this->assertEqualsWithDelta(70000.0, $margin['margin_purchase'], 0.001);
        $this->assertEqualsWithDelta(30000.0, $margin['margin_gross'], 0.001);
        $this->assertEqualsWithDelta(25423.73, $margin['margin_net'], 0.001);
        $this->assertEqualsWithDelta(4576.27, $margin['margin_vat'], 0.001);
        $this->assertEqualsWithDelta(25423.73, $margin['net'], 0.001);
        $this->assertEqualsWithDelta(4576.27, $margin['vat'], 0.001);
        $this->assertSame(100000.0, $margin['gross']);

        // A loss-making margin sale carries no VAT on a negative margin.
        $loss = $calc->calculate(50000, 'margin', 60000, 18);
        $this->assertEqualsWithDelta(0.0, $loss['margin_gross'], 0.001);
        $this->assertEqualsWithDelta(0.0, $loss['vat'], 0.001);

        $exempt = $calc->calculate(10000, 'exempt', null, 18);
        $this->assertEqualsWithDelta(0.0, $exempt['rate'], 0.001);
        $this->assertEqualsWithDelta(10000.0, $exempt['net'], 0.001);
        $this->assertEqualsWithDelta(0.0, $exempt['vat'], 0.001);

        // Unknown tracks safely fall back to the standard track.
        $fallback = $calc->calculate(11800, 'bogus', null, 18);
        $this->assertSame('standard', $fallback['track']);
        $this->assertEqualsWithDelta(1800.0, $fallback['vat'], 0.001);

        $none = $calc->calculate(10000, 'none', null, 18);
        $this->assertSame('none', $none['track']);
        $this->assertEqualsWithDelta(0.0, $none['vat'], 0.001);
    }

    public function test_tax_helpers_default_to_18_percent_and_5000_threshold_with_fallbacks(): void
    {
        $this->assertSame('licensed', showroom_business_type());
        $this->assertSame('', showroom_business_number());
        $this->assertFalse(showroom_tax_ready());
        $this->assertSame('ע.מ', showroom_business_number_label());
        $this->assertSame(18.0, showroom_vat_rate());
        $this->assertSame(5000.0, showroom_allocation_threshold());
        $this->assertFalse(showroom_is_exempt());

        Setting::put('tax.business_type', 'company');
        Setting::put('tax.business_number', '034567891');
        Setting::put('tax.vat_rate', '17');
        Setting::put('tax.allocation_threshold', '7,500');

        $this->assertSame('company', showroom_business_type());
        $this->assertSame('034567891', showroom_business_number());
        $this->assertTrue(showroom_tax_ready());
        $this->assertSame('ח.פ', showroom_business_number_label());
        $this->assertSame(17.0, showroom_vat_rate());
        $this->assertSame(7500.0, showroom_allocation_threshold());

        Setting::put('tax.business_type', 'bogus');
        Setting::put('tax.vat_rate', '0');
        Setting::put('tax.allocation_threshold', '-5');

        $this->assertSame('licensed', showroom_business_type());
        $this->assertSame(18.0, showroom_vat_rate());
        $this->assertSame(0.0, showroom_allocation_threshold());

        Setting::put('tax.business_type', 'exempt');
        $this->assertTrue(showroom_is_exempt());
    }

    public function test_paid_in_full_sale_issues_tax_invoice_receipt_with_vat_and_snapshots(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        Setting::put('showroom.name', 'Apex Motors');
        Setting::put('showroom.phone', '052-123-4567');
        Setting::put('showroom.email', 'hello@apex.example');
        Setting::put('showroom.city', 'herzliya');
        Setting::put('showroom.address', '5 Hertsliya Road');

        $car = $this->car(['license_plate' => '12-345-67']);
        $customer = $this->customer(['full_name' => 'Dana Levi']);
        $year = (int) now()->year;
        $expectedNumber = $year.'-000001';

        $response = $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'vat_track' => 'standard',
            'payments' => [
                ['method' => 'cash', 'amount' => '118,000'],
            ],
        ]);

        $response->assertRedirect(route('admin.sales.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success', __('ui.flash.sale_completed', ['invoice' => $expectedNumber]));
        $response->assertSessionHas('sale_customer_id', $customer->id);

        $sale = Sale::where('car_id', $car->id)->firstOrFail();
        $this->assertSame('completed', $sale->status);
        $this->assertSame('standard', $sale->vat_track);
        $this->assertSame('paid', $sale->payment_status);
        $this->assertSame('sold', $car->fresh()->status);

        $documents = $sale->documents()->get();
        $this->assertCount(1, $documents);

        $doc = $documents->first();
        $this->assertSame(Document::TYPE_TAX_INVOICE_RECEIPT, $doc->type);
        $this->assertSame(Document::STATUS_ISSUED, $doc->status);
        $this->assertSame('internal', $doc->driver);
        $this->assertSame($year, $doc->sequence_year);
        $this->assertSame(1, $doc->number);
        $this->assertSame($expectedNumber, $doc->number_display);
        $this->assertSame($year.'-000001', $doc->number_display);
        $this->assertSame('standard', $doc->vat_track);
        $this->assertSame('18.00', $doc->vat_rate);
        $this->assertSame('118000.00', $doc->gross_total);
        $this->assertSame('100000.00', $doc->net_total);
        $this->assertSame('18000.00', $doc->vat_amount);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $doc->allocation_status);
        $this->assertNull($doc->allocation_number);
        $this->assertSame($admin->id, $doc->created_by);
        $this->assertTrue($doc->issued_at->isToday());
        $this->assertSame($sale->sale_date->toDateString(), $doc->sale_date->toDateString());

        $this->assertSame('Apex Motors', $doc->seller_snapshot['name']);
        $this->assertSame('licensed', $doc->seller_snapshot['business_type']);
        $this->assertSame('034567891', $doc->seller_snapshot['business_number']);
        $this->assertSame('5 Hertsliya Road', $doc->seller_snapshot['address']);
        $this->assertSame('הרצליה', $doc->seller_snapshot['city']);
        $this->assertSame('052-123-4567', $doc->seller_snapshot['phone']);
        $this->assertSame('hello@apex.example', $doc->seller_snapshot['email']);
        $this->assertEqualsWithDelta(18.0, $doc->seller_snapshot['vat_rate'], 0.001);

        $this->assertSame('private', $doc->customer_snapshot['entity_type']);
        $this->assertSame('Dana Levi', $doc->customer_snapshot['full_name']);
        $this->assertSame($customer->national_id, $doc->customer_snapshot['national_id']);
        $this->assertNull($doc->customer_snapshot['business_name']);
        $this->assertNull($doc->customer_snapshot['business_number']);

        $this->assertSame('Mercedes-Benz S 580', $doc->car_snapshot['title']);
        $this->assertSame('TaxBrand', $doc->car_snapshot['brand']);
        $this->assertSame($car->stock_no, $doc->car_snapshot['stock_no']);
        $this->assertSame('12-345-67', $doc->car_snapshot['license_plate']);
        $this->assertSame(2024, $doc->car_snapshot['year']);
        $this->assertSame('Black', $doc->car_snapshot['color']);
        $this->assertSame('used', $doc->car_snapshot['condition']);

        $this->assertSame(1, $doc->events()->count());
        $this->assertSame('issued', $doc->events()->first()->event);
        $this->assertSame($admin->id, $doc->events()->first()->user_id);

        // A tax invoice-receipt already acknowledges full payment: no
        // separate receipts are issued for a sale paid at signing.
        $this->assertSame(0, Document::where('sale_id', $sale->id)->where('type', Document::TYPE_RECEIPT)->count());

        // Issued documents keep the original snapshot even after edits.
        $customer->forceFill(['full_name' => 'Renamed Buyer'])->save();
        $car->forceFill(['title' => 'Renamed Car', 'license_plate' => '99-999-99'])->save();
        $doc->refresh();
        $this->assertSame('Dana Levi', $doc->customer_snapshot['full_name']);
        $this->assertSame('Mercedes-Benz S 580', $doc->car_snapshot['title']);
        $this->assertSame('12-345-67', $doc->car_snapshot['license_plate']);
    }

    public function test_partial_payments_issue_invoice_and_receipts_then_later_payment_completes_and_stamps(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        $car = $this->car();
        $customer = $this->customer();
        $year = (int) now()->year;

        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'vat_track' => 'standard',
            'payments' => [
                ['method' => 'cash', 'amount' => '40,000', 'reference' => 'CASH-1'],
                ['method' => 'check', 'amount' => '20,000', 'reference' => 'CHQ-77'],
            ],
        ])->assertRedirect(route('admin.sales.index'))->assertSessionHasNoErrors();

        $sale = Sale::where('car_id', $car->id)->firstOrFail();
        $this->assertSame('partial', $sale->payment_status);
        $this->assertSame('mixed', $sale->payment_method);
        $this->assertSame(2, $sale->payments()->count());

        $invoice = $sale->documents()->where('type', Document::TYPE_TAX_INVOICE)->sole();
        $this->assertSame($year.'-000001', $invoice->number_display);
        $this->assertSame('118000.00', $invoice->gross_total);
        $this->assertSame('100000.00', $invoice->net_total);
        $this->assertSame('18000.00', $invoice->vat_amount);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $invoice->allocation_status);
        $this->assertTrue($sale->primaryDocument()->is($invoice));

        $receipts = $sale->documents()->where('type', Document::TYPE_RECEIPT)->orderBy('number')->get();
        $this->assertCount(2, $receipts);
        $this->assertSame('R-'.$year.'-00001', $receipts[0]->number_display);
        $this->assertSame('R-'.$year.'-00002', $receipts[1]->number_display);
        $this->assertSame('40000.00', $receipts[0]->gross_total);
        $this->assertSame('20000.00', $receipts[1]->gross_total);
        $this->assertSame('0.00', $receipts[0]->vat_amount);
        $this->assertSame('0.00', $receipts[0]->vat_rate);
        $this->assertSame('none', $receipts[0]->vat_track);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $receipts[0]->allocation_status);

        $payments = $sale->payments()->orderBy('id')->get();
        $this->assertSame($receipts[0]->id, $payments[0]->receipt_document_id);
        $this->assertSame($receipts[1]->id, $payments[1]->receipt_document_id);
        $this->assertSame($receipts[0]->id, $payments[0]->receipt->id);
        $this->assertSame('קבלה בגין תשלום — מזומן', $receipts[0]->notes);
        $this->assertSame('קבלה בגין תשלום — צ׳ק', $receipts[1]->notes);

        $pdf = app(DocumentPdf::class);
        $beforePayment = $pdf->viewData($invoice);
        $this->assertFalse($beforePayment['paidInFull']);
        $this->assertNull($beforePayment['stamp']);
        $this->assertStringNotContainsString('שולם במלואו', $this->renderDocumentHtml($invoice));

        $receiptHtml = $this->renderDocumentHtml($receipts[0]);
        $this->assertStringContainsString('קבלה', $receiptHtml);
        $this->assertStringContainsString($receipts[0]->number_display, $receiptHtml);
        $this->assertStringContainsString('קבלה בגין תשלום — מזומן', $receiptHtml);
        $this->assertStringContainsString('CASH-1', $receiptHtml);
        $this->assertStringNotContainsString('שולם במלואו', $receiptHtml);
        $this->assertNull($pdf->viewData($receipts[0])['stamp']);

        $this->actingAs($admin)
            ->post(route('admin.sales.payments.store', $sale), [
                'method' => 'bank_transfer',
                'amount' => '58,000',
                'reference' => 'WIRE-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.payment_recorded', ['receipt' => 'R-'.$year.'-00003']));

        $sale->refresh();
        $this->assertSame('paid', $sale->payment_status);
        $this->assertSame('mixed', $sale->payment_method);
        $this->assertSame(3, $sale->payments()->count());
        $this->assertSame(1, $sale->documents()->where('type', Document::TYPE_TAX_INVOICE)->count());
        $this->assertSame('118000.00', $invoice->fresh()->gross_total);

        $laterReceipt = Document::where('number_display', 'R-'.$year.'-00003')->sole();
        $this->assertSame('58000.00', $laterReceipt->gross_total);
        $this->assertNotNull($laterReceipt->payment_id);
        $this->assertSame($laterReceipt->id, Payment::find($laterReceipt->payment_id)->receipt_document_id);

        $afterPayment = $pdf->viewData($invoice->fresh());
        $this->assertTrue($afterPayment['paidInFull']);
        $this->assertNotNull($afterPayment['stamp']);
        $this->assertStringStartsWith('data:image/png;base64,', $afterPayment['stamp']);

        $invoiceHtml = $this->renderDocumentHtml($invoice->fresh());
        $this->assertStringContainsString('שולם במלואו', $invoiceHtml);
        $this->assertStringContainsString('alt="שולם"', $invoiceHtml);
        $this->assertStringContainsString('data:image/png;base64,', $invoiceHtml);
        $this->assertStringContainsString('R-'.$year.'-00003', $invoiceHtml);

        // Overpaying the remaining balance is rejected and creates nothing.
        $this->actingAs($admin)
            ->post(route('admin.sales.payments.store', $sale), [
                'method' => 'cash',
                'amount' => '1',
            ])
            ->assertSessionHasErrors(['amount' => __('ui.admin.sales.payment_exceeds_remaining')]);
        $this->assertSame(3, $sale->payments()->count());
        $this->assertSame(4, Document::where('sale_id', $sale->id)->count());

        $this->actingAs($admin)
            ->post(route('admin.sales.payments.store', $sale), [
                'method' => 'cash',
                'amount' => '0',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_business_customer_allocation_rules_and_tracks(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        $businessId = $this->validIsraeliId('51512345');
        $year = (int) now()->year;

        $businessSale = function (array $carOverrides, array $overrides = []) use ($admin, $businessId): Sale {
            return $this->completeSale($admin, $carOverrides, array_merge([
                'customer_type' => 'business',
                'business_name' => 'Cohen Motors Ltd',
                'business_number' => $businessId,
            ], $overrides));
        };

        // Business customer, standard track, above 5,000 net, no allocation.
        $customer = $this->customer();
        $sale = $this->completeSale($admin, [], [
            'customer_type' => 'business',
            'business_name' => 'Cohen Motors Ltd',
            'business_number' => ' 515-123-45'.$businessId[8],
        ], $customer);

        $doc = $sale->primaryDocument();
        $this->assertSame(Document::TYPE_TAX_INVOICE_RECEIPT, $doc->type);
        $this->assertSame($year.'-000001', $doc->number_display);
        $this->assertSame(Document::ALLOCATION_MISSING, $doc->allocation_status);
        $this->assertNull($doc->allocation_number);
        $this->assertSame('business', $doc->customer_snapshot['entity_type']);
        $this->assertSame('Cohen Motors Ltd', $doc->customer_snapshot['business_name']);
        $this->assertSame($businessId, $doc->customer_snapshot['business_number']);
        $this->assertSame($customer->national_id, $doc->customer_snapshot['national_id']);

        $customer->refresh();
        $this->assertSame('business', $customer->entity_type);
        $this->assertSame('Cohen Motors Ltd', $customer->business_name);
        $this->assertSame($businessId, $customer->business_number);

        $html = $this->renderDocumentHtml($doc);
        $this->assertStringContainsString('נדרש מספר הקצאה — טרם הוזן.', $html);
        $this->assertStringContainsString('Cohen Motors Ltd', $html);
        $this->assertStringContainsString($businessId, $html);

        // Same sale with an allocation number supplied (normalized to 9 digits).
        $withAllocation = $businessSale([], [
            'allocation_number' => '۱۲۳ 456 789',
        ]);
        $allocatedDoc = $withAllocation->primaryDocument();
        $this->assertSame($year.'-000002', $allocatedDoc->number_display);
        $this->assertSame(Document::ALLOCATION_PROVIDED, $allocatedDoc->allocation_status);
        $this->assertSame('123456789', $allocatedDoc->allocation_number);
        $allocatedHtml = $this->renderDocumentHtml($allocatedDoc);
        $this->assertStringContainsString('מספר הקצאה (רשות המסים):', $allocatedHtml);
        $this->assertStringContainsString('123456789', $allocatedHtml);
        $this->assertStringNotContainsString('נדרש מספר הקצאה', $allocatedHtml);

        // Net taxable of exactly 5,000 (gross 5,900) is not above the threshold.
        $atThreshold = $businessSale([], [
            'sale_price' => '5,900',
            'payments' => [['method' => 'cash', 'amount' => '5,900']],
        ]);
        $thresholdDoc = $atThreshold->primaryDocument();
        $this->assertSame('5900.00', $thresholdDoc->gross_total);
        $this->assertSame('5000.00', $thresholdDoc->net_total);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $thresholdDoc->allocation_status);

        // A private customer never needs an allocation number.
        $privateSale = $this->completeSale($admin);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $privateSale->primaryDocument()->allocation_status);

        // Margin-track sales to businesses never need an allocation number,
        // because the buyer cannot deduct input VAT.
        $marginSale = $businessSale(['cost_price' => 50000, 'purchased_from' => 'private'], [
            'sale_price' => '100,000',
            'vat_track' => 'margin',
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ]);
        $marginDoc = $marginSale->primaryDocument();
        $this->assertSame(Document::TRACK_MARGIN, $marginDoc->vat_track);
        $this->assertSame('100000.00', $marginDoc->gross_total);
        $this->assertSame('42372.88', $marginDoc->net_total);
        $this->assertSame('7627.12', $marginDoc->vat_amount);
        $this->assertSame('50000.00', $marginDoc->margin_purchase);
        $this->assertSame('50000.00', $marginDoc->margin_gross);
        $this->assertSame('42372.88', $marginDoc->margin_net);
        $this->assertSame('7627.12', $marginDoc->margin_vat);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $marginDoc->allocation_status);
        $this->assertSame('margin', $marginSale->vat_track);
        $this->assertSame('50000.00', $marginSale->purchase_price);

        $marginHtml = $this->renderDocumentHtml($marginDoc);
        $this->assertStringContainsString('עלות רכישה לקיזוז', $marginHtml);
        $this->assertStringContainsString('פער חייב במע״מ', $marginHtml);
        $this->assertStringContainsString('מע״מ על הפער (18%)', $marginHtml);
    }

    public function test_business_number_rule_and_business_customer_validation(): void
    {
        $this->assertTrue(validator(['n' => '034567891'], ['n' => [new BusinessNumber]])->passes());

        $failed = validator(['n' => '034567892'], ['n' => [new BusinessNumber]]);
        $this->assertTrue($failed->fails());
        $this->assertSame(__('ui.validation.business_number'), $failed->errors()->first('n'));

        $admin = $this->admin();
        $car = $this->car();
        $customer = $this->customer();
        $businessId = $this->validIsraeliId('51512345');

        $payload = [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'vat_track' => 'standard',
            'customer_type' => 'business',
            'payments' => [['method' => 'cash', 'amount' => '118,000']],
        ];

        $this->actingAs($admin)
            ->post(route('admin.sales.store'), $payload)
            ->assertSessionHasErrors([
                'business_name' => __('ui.validation.business_name_required'),
                'business_number' => __('ui.validation.business_number_required'),
            ]);

        $this->actingAs($admin)
            ->post(route('admin.sales.store'), array_merge($payload, [
                'business_name' => 'Cohen Motors Ltd',
                'business_number' => '12345',
            ]))
            ->assertSessionHasErrors(['business_number' => __('ui.validation.business_number')]);

        $this->actingAs($admin)
            ->post(route('admin.sales.store'), array_merge($payload, [
                'business_name' => 'Cohen Motors Ltd',
                'business_number' => '034567892',
            ]))
            ->assertSessionHasErrors(['business_number' => __('ui.validation.business_number')]);

        $this->assertSame(0, Sale::count());
        $this->assertSame('available', $car->fresh()->status);
        $this->assertSame('private', $customer->fresh()->entity_type);
        $this->assertSame(0, Document::count());

        // Quick-add endpoint validates and stores business details.
        $quickId = $this->validIsraeliId('02345678');

        $this->actingAs($admin)
            ->postJson(route('admin.customers.quick'), [
                'full_name' => 'Business Buyer',
                'phone' => '053-222-3344',
                'national_id' => $quickId,
                'entity_type' => 'business',
                'business_name' => 'Levi Cars Ltd',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('business_number');

        $this->actingAs($admin)
            ->postJson(route('admin.customers.quick'), [
                'full_name' => 'Business Buyer',
                'phone' => '053-222-3344',
                'national_id' => $quickId,
                'entity_type' => 'business',
                'business_name' => 'Levi Cars Ltd',
                'business_number' => '12345',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('business_number');

        $this->actingAs($admin)
            ->postJson(route('admin.customers.quick'), [
                'full_name' => 'Business Buyer',
                'phone' => '053-222-3344',
                'national_id' => $quickId,
                'entity_type' => 'business',
                'business_name' => 'Levi Cars Ltd',
                'business_number' => '٥١٥١٢٣٤٥'.$businessId[8],
            ])
            ->assertCreated()
            ->assertJsonPath('customer.entity_type', 'business')
            ->assertJsonPath('customer.business_name', 'Levi Cars Ltd')
            ->assertJsonPath('customer.business_number', $businessId);

        $this->assertDatabaseHas('customers', [
            'national_id' => $quickId,
            'entity_type' => 'business',
            'business_name' => 'Levi Cars Ltd',
            'business_number' => $businessId,
        ]);
    }

    public function test_margin_track_defaults_from_private_purchase_and_can_be_overridden(): void
    {
        $admin = $this->admin();
        $this->configureTax();

        // Private purchase with a known cost defaults to the margin track.
        $privateCar = $this->car([
            'title' => 'Private Trade-In Car',
            'cost_price' => 70000,
            'purchased_from' => 'private',
            'purchase_date' => '2026-11-01',
            'purchase_invoice_no' => 'PRIV-1',
        ]);

        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $privateCar->id,
            'customer_id' => $this->customer()->id,
            'sale_price' => '100,000',
            'discount' => '0',
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ])->assertRedirect(route('admin.sales.index'))->assertSessionHasNoErrors();

        $marginSale = Sale::where('car_id', $privateCar->id)->firstOrFail();
        $this->assertSame('margin', $marginSale->vat_track);
        $this->assertSame('70000.00', $marginSale->purchase_price);

        $marginDoc = $marginSale->primaryDocument();
        $this->assertSame(Document::TYPE_TAX_INVOICE_RECEIPT, $marginDoc->type);
        $this->assertSame(Document::TRACK_MARGIN, $marginDoc->vat_track);
        $this->assertSame('100000.00', $marginDoc->gross_total);
        $this->assertSame('25423.73', $marginDoc->net_total);
        $this->assertSame('4576.27', $marginDoc->vat_amount);
        $this->assertSame('70000.00', $marginDoc->margin_purchase);
        $this->assertSame('30000.00', $marginDoc->margin_gross);

        // A dealer purchase without an explicit track uses the standard track.
        $dealerSale = $this->completeSale($admin, [
            'title' => 'Dealer Car',
            'purchased_from' => 'dealer',
            'cost_price' => null,
        ], [
            'sale_price' => '100,000',
            'vat_track' => null,
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ]);
        $this->assertSame('standard', $dealerSale->vat_track);
        $dealerDoc = $dealerSale->primaryDocument();
        $this->assertSame('standard', $dealerDoc->vat_track);
        $this->assertSame('100000.00', $dealerDoc->gross_total);
        $this->assertSame('84745.76', $dealerDoc->net_total);
        $this->assertSame('15254.24', $dealerDoc->vat_amount);
        $this->assertNull($dealerDoc->margin_gross);

        // Private source without a recorded cost also falls back to standard.
        $noCostSale = $this->completeSale($admin, [
            'title' => 'Private No Cost Car',
            'purchased_from' => 'private',
            'cost_price' => null,
        ], [
            'sale_price' => '100,000',
            'vat_track' => null,
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ]);
        $this->assertSame('standard', $noCostSale->vat_track);

        // Explicit margin track requires a purchase price.
        $dealerNoCost = $this->car([
            'title' => 'Dealer Margin Missing Cost',
            'purchased_from' => 'dealer',
            'cost_price' => null,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.sales.create'))
            ->post(route('admin.sales.store'), [
                'car_id' => $dealerNoCost->id,
                'customer_id' => $this->customer()->id,
                'sale_price' => '100,000',
                'vat_track' => 'margin',
                'payments' => [['method' => 'cash', 'amount' => '100,000']],
            ])
            ->assertRedirect(route('admin.sales.create'))
            ->assertSessionHasErrors(['purchase_price' => __('ui.admin.sales.purchase_price_required')]);

        $this->assertSame('available', $dealerNoCost->fresh()->status);
        $this->assertSame(0, Sale::where('car_id', $dealerNoCost->id)->count());

        // An explicit purchase price overrides the car's recorded cost.
        $explicitMarginSale = $this->completeSale($admin, [
            'title' => 'Dealer Margin Car',
            'purchased_from' => 'dealer',
            'cost_price' => 90000,
        ], [
            'sale_price' => '100,000',
            'vat_track' => 'margin',
            'purchase_price' => '60,000',
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ]);
        $explicitDoc = $explicitMarginSale->primaryDocument();
        $this->assertSame('margin', $explicitDoc->vat_track);
        $this->assertSame('60000.00', $explicitDoc->margin_purchase);
        $this->assertSame('40000.00', $explicitDoc->margin_gross);
        $this->assertSame('33898.31', $explicitDoc->margin_net);
        $this->assertSame('6101.69', $explicitDoc->margin_vat);
    }

    public function test_car_source_fields_are_saved_and_shown_on_the_admin_form(): void
    {
        $admin = $this->admin();
        $brand = Brand::create(['name' => 'SourceBrand', 'slug' => 'source-brand', 'country' => 'Germany']);

        $payload = [
            'brand_id' => $brand->id,
            'title' => 'Source Test Car',
            'year' => 2024,
            'price' => '150,000',
            'cost_price' => '85,000',
            'purchased_from' => 'dealer',
            'purchase_date' => '2026-11-20',
            'purchase_invoice_no' => 'INV-555',
            'mileage' => '12,000',
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ];

        $this->actingAs($admin)
            ->post(route('admin.cars.store'), $payload)
            ->assertRedirect(route('admin.cars.index'))
            ->assertSessionHasNoErrors();

        $car = Car::where('title', 'Source Test Car')->firstOrFail();
        $this->assertSame('dealer', $car->purchased_from);
        $this->assertSame('2026-11-20', $car->purchase_date->format('Y-m-d'));
        $this->assertSame('INV-555', $car->purchase_invoice_no);
        $this->assertSame('85000.00', $car->cost_price);

        $this->actingAs($admin)
            ->post(route('admin.cars.store'), array_merge($payload, [
                'title' => 'Bad Source Car',
                'purchased_from' => 'junk',
            ]))
            ->assertSessionHasErrors(['purchased_from']);
        $this->assertDatabaseMissing('cars', ['title' => 'Bad Source Car']);

        $this->actingAs($admin)
            ->get(route('admin.cars.create'))
            ->assertOk()
            ->assertSee('name="purchased_from"', false)
            ->assertSee('name="purchase_date"', false)
            ->assertSee('name="purchase_invoice_no"', false)
            ->assertSee(__('ui.enums.purchased_from.private'))
            ->assertSee(__('ui.enums.purchased_from.dealer'))
            ->assertSee(__('ui.enums.purchased_from.auction'));

        $this->actingAs($admin)
            ->get(route('admin.cars.edit', $car))
            ->assertOk()
            ->assertSee('name="purchased_from"', false)
            ->assertSee('value="2026-11-20"', false)
            ->assertSee('value="INV-555"', false);
    }

    public function test_showroom_without_tax_identity_issues_only_a_sale_confirmation(): void
    {
        $admin = $this->admin();
        $car = $this->car();
        $customer = $this->customer();
        $year = (int) now()->year;

        // No tax settings exist yet: only a non-tax internal confirmation.
        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'vat_track' => 'standard',
            'payments' => [['method' => 'cash', 'amount' => '30,000']],
        ])->assertRedirect(route('admin.sales.index'))->assertSessionHasNoErrors();

        $sale = Sale::where('car_id', $car->id)->firstOrFail();
        $this->assertSame('partial', $sale->payment_status);

        $doc = $sale->primaryDocument();
        $this->assertSame(Document::TYPE_SALE_CONFIRMATION, $doc->type);
        $this->assertSame('S-'.$year.'-00001', $doc->number_display);
        $this->assertSame('none', $doc->vat_track);
        $this->assertSame('0.00', $doc->vat_rate);
        $this->assertSame('118000.00', $doc->gross_total);
        $this->assertSame('118000.00', $doc->net_total);
        $this->assertSame('0.00', $doc->vat_amount);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $doc->allocation_status);
        $this->assertSame('', $doc->seller_snapshot['business_number']);
        $this->assertSame(1, Document::count());

        $payment = $sale->payments()->firstOrFail();
        $this->assertNull($payment->receipt_document_id);
        $this->assertSame(0, Document::where('type', Document::TYPE_RECEIPT)->count());

        $html = $this->renderDocumentHtml($doc);
        $this->assertStringContainsString('אישור מכירה', $html);
        $this->assertStringContainsString('זהו מסמך פנימי ואינו חשבונית מס', $html);
        $this->assertStringNotContainsString('שולם במלואו', $html);

        // Later payments while tax identity is still missing never issue a receipt.
        $this->actingAs($admin)
            ->post(route('admin.sales.payments.store', $sale), [
                'method' => 'bank_transfer',
                'amount' => '88,000',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.payment_recorded_plain'));

        $this->assertSame('paid', $sale->fresh()->payment_status);
        $this->assertSame(1, Document::count());
        $this->assertNull($sale->payments()->orderByDesc('id')->first()->receipt_document_id);
    }

    public function test_legacy_sale_keeps_its_invoice_until_a_proper_document_is_issued(): void
    {
        $admin = $this->admin();
        $sale = $this->completeSale($admin);
        $year = (int) now()->year;

        // Simulate a sale that predates the document system: it only has its
        // legacy sale row and invoice number.
        Document::query()->delete();
        $this->assertSame(0, Document::count());
        $legacyInvoiceNo = $sale->invoice_no;
        $legacyNumber = $sale->primaryDocument();
        $this->assertNull($legacyNumber);

        // Without a tax identity, issuing a tax document is blocked.
        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.issue-document', $sale))
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('error', __('ui.flash.tax_not_configured'));
        $this->assertSame(0, Document::count());

        // The legacy invoice PDF remains available through the fallback path.
        $legacyPdf = $this->actingAs($admin)->get(route('admin.sales.invoice', $sale));
        $legacyPdf->assertOk();
        $legacyPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $legacyPdf->getContent());

        $this->configureTax();

        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.issue-document', $sale))
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('success', __('ui.flash.document_issued', ['number' => $year.'-000001']));

        $doc = $sale->documents()->sole();
        $this->assertSame(Document::TYPE_TAX_INVOICE_RECEIPT, $doc->type);
        $this->assertSame($year.'-000001', $doc->number_display);
        $this->assertSame('118000.00', $doc->gross_total);
        $this->assertSame('18000.00', $doc->vat_amount);
        $this->assertTrue($doc->issued_at->isToday());
        $this->assertSame($sale->sale_date->toDateString(), $doc->sale_date->toDateString());
        $this->assertSame($legacyInvoiceNo, $sale->fresh()->invoice_no);

        $log = AuditLog::where('table_name', 'documents')->where('record_id', $doc->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('CREATE', $log->action);
        $this->assertSame($year.'-000001', $log->new_values['number']);
        $this->assertStringContainsString('document_issued', $log->description);

        // A second attempt is refused because a primary document already exists.
        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.issue-document', $sale))
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('error', __('ui.flash.document_exists'));
        $this->assertSame(1, $sale->documents()->count());

        // The sale invoice route now serves the issued document.
        $newPdf = $this->actingAs($admin)->get(route('admin.sales.invoice', $sale));
        $newPdf->assertOk();
        $newPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $newPdf->getContent());
    }

    public function test_cancelling_a_sale_issues_a_credit_note_marks_original_and_returns_car(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        $year = (int) now()->year;

        $sale = $this->completeSale($admin, ['license_plate' => '12-345-67'], [
            'payments' => [['method' => 'cash', 'amount' => '118,000', 'reference' => 'REC-1']],
        ], $this->customer(['full_name' => 'Dana Levi']));

        $car = $sale->car;
        $invoice = $sale->primaryDocument();
        $this->assertSame(Document::TYPE_TAX_INVOICE_RECEIPT, $invoice->type);
        $this->assertSame($year.'-000001', $invoice->number_display);

        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $sale), ['reason' => 'הלקוח ביטל'])
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('success', __('ui.flash.sale_cancelled', ['credit_note' => 'C-'.$year.'-00001']));

        $sale->refresh();
        $this->assertSame('cancelled', $sale->status);
        $this->assertNotNull($sale->cancelled_at);
        $this->assertSame('הלקוח ביטל', $sale->cancel_reason);
        $this->assertSame('available', $car->fresh()->status);
        $this->assertSame(1, $sale->payments()->count());
        $this->assertSame(1, $sale->documents()->where('type', Document::TYPE_TAX_INVOICE_RECEIPT)->count());

        $invoice->refresh();
        $this->assertTrue($invoice->isCancelled());
        $this->assertSame(Document::STATUS_CANCELLED, $invoice->status);
        $this->assertNotNull($invoice->cancelled_at);
        $this->assertSame('הלקוח ביטל', $invoice->cancel_reason);
        $this->assertSame('118000.00', $invoice->gross_total);
        $this->assertSame('18000.00', $invoice->vat_amount);

        $creditNote = $sale->documents()->where('type', Document::TYPE_CREDIT_NOTE)->sole();
        $this->assertSame('C-'.$year.'-00001', $creditNote->number_display);
        $this->assertSame(Document::STATUS_ISSUED, $creditNote->status);
        $this->assertSame($invoice->id, $creditNote->parent_id);
        $this->assertSame('standard', $creditNote->vat_track);
        $this->assertSame('18.00', $creditNote->vat_rate);
        $this->assertSame('118000.00', $creditNote->gross_total);
        $this->assertSame('100000.00', $creditNote->net_total);
        $this->assertSame('18000.00', $creditNote->vat_amount);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $creditNote->allocation_status);
        $this->assertSame('הלקוח ביטל', $creditNote->cancel_reason);
        $this->assertSame('הלקוח ביטל', $creditNote->notes);
        $this->assertSame($invoice->customer_snapshot, $creditNote->customer_snapshot);
        $this->assertSame($invoice->car_snapshot, $creditNote->car_snapshot);
        $this->assertSame($invoice->seller_snapshot, $creditNote->seller_snapshot);
        $this->assertTrue($creditNote->issued_at->isToday());

        $cancelEvent = $invoice->events()->where('event', 'cancelled')->first();
        $this->assertNotNull($cancelEvent);
        $this->assertSame('C-'.$year.'-00001', $cancelEvent->meta['credit_note']);
        $this->assertSame('הלקוח ביטל', $cancelEvent->meta['reason']);

        $creditEvent = $creditNote->events()->where('event', 'issued')->first();
        $this->assertNotNull($creditEvent);
        $this->assertSame($invoice->number_display, $creditEvent->meta['cancels']);

        $audit = AuditLog::where('action', 'CANCEL')->where('table_name', 'sales')->where('record_id', $sale->id)->get();
        $this->assertCount(1, $audit);
        $this->assertSame('cancelled', $audit[0]->new_values['status']);
        $this->assertSame('C-'.$year.'-00001', $audit[0]->new_values['credit_note']);
        $this->assertSame($admin->name, $audit[0]->user_name);

        // Cancelling again is idempotent and never duplicates the credit note.
        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $sale), ['reason' => 'again'])
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('success', __('ui.flash.sale_cancelled', ['credit_note' => 'C-'.$year.'-00001']));

        $this->assertSame(1, $sale->documents()->where('type', Document::TYPE_CREDIT_NOTE)->count());
        $this->assertSame('הלקוח ביטל', $sale->fresh()->cancel_reason);
        $this->assertSame(1, AuditLog::where('action', 'CANCEL')->where('table_name', 'sales')->where('record_id', $sale->id)->count());

        // Payments can no longer be recorded on a cancelled sale.
        $this->actingAs($admin)
            ->post(route('admin.sales.payments.store', $sale), [
                'method' => 'cash',
                'amount' => '10',
            ])
            ->assertSessionHasErrors(['amount' => __('ui.admin.sales.payment_cancelled_sale')]);
        $this->assertSame(1, $sale->payments()->count());

        // The original invoice is never stamped and clearly shows cancellation.
        $pdf = app(DocumentPdf::class);
        $invoiceData = $pdf->viewData($invoice->fresh());
        $this->assertTrue($invoiceData['paidInFull']);
        $this->assertNull($invoiceData['stamp']);

        $invoiceHtml = $this->renderDocumentHtml($invoice->fresh());
        $this->assertStringContainsString('badge-cancel', $invoiceHtml);
        $this->assertStringContainsString('מבוטל', $invoiceHtml);
        $this->assertStringContainsString('מסמך מבוטל', $invoiceHtml);
        $this->assertStringContainsString('הוצאה תעודת זיכוי בגין מסמך זה', $invoiceHtml);
        $this->assertStringContainsString('הלקוח ביטל', $invoiceHtml);
        $this->assertStringNotContainsString('שולם במלואו', $invoiceHtml);

        // The credit note references the original and carries no paid stamp.
        $this->assertNull($pdf->viewData($creditNote)['stamp']);
        $creditHtml = $this->renderDocumentHtml($creditNote);
        $this->assertStringContainsString('תעודת זיכוי', $creditHtml);
        $this->assertStringContainsString('מסמך זה מבטל את המסמך', $creditHtml);
        $this->assertStringContainsString($invoice->number_display, $creditHtml);
        $this->assertStringContainsString('סכום הזיכוי', $creditHtml);
        $this->assertStringContainsString('C-'.$year.'-00001', $creditHtml);
        $this->assertStringNotContainsString('תודה שרכשתם', $creditHtml);
        $this->assertStringNotContainsString('שולם במלואו', $creditHtml);

        // A cancelled sale with no explicit reason uses the Hebrew default reason.
        $secondSale = $this->completeSale($admin);
        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $secondSale), ['reason' => ''])
            ->assertSessionHas('success', __('ui.flash.sale_cancelled', ['credit_note' => 'C-'.$year.'-00002']));

        $this->assertSame('ביטול עסקה', $secondSale->fresh()->cancel_reason);
        $secondCredit = $secondSale->documents()->where('type', Document::TYPE_CREDIT_NOTE)->sole();
        $this->assertSame('ביטול עסקה', $secondCredit->cancel_reason);
    }

    public function test_exempt_dealer_issues_business_invoice_and_receipt_without_vat(): void
    {
        $admin = $this->admin();
        $this->configureTax(['tax.business_type' => 'exempt']);
        $year = (int) now()->year;

        $sale = $this->completeSale($admin, [], [
            'sale_price' => '10,000',
            'vat_track' => 'standard', // forced to exempt for an exempt dealer
            'payments' => [['method' => 'cash', 'amount' => '10,000']],
        ]);

        $this->assertSame('exempt', $sale->vat_track);

        $invoice = $sale->documents()->where('type', Document::TYPE_BUSINESS_INVOICE)->sole();
        $this->assertSame('E-'.$year.'-00001', $invoice->number_display);
        $this->assertSame('exempt', $invoice->vat_track);
        $this->assertSame('0.00', $invoice->vat_rate);
        $this->assertSame('10000.00', $invoice->gross_total);
        $this->assertSame('10000.00', $invoice->net_total);
        $this->assertSame('0.00', $invoice->vat_amount);
        $this->assertSame(Document::ALLOCATION_NOT_REQUIRED, $invoice->allocation_status);
        $this->assertSame('exempt', $invoice->seller_snapshot['business_type']);

        $receipt = $sale->documents()->where('type', Document::TYPE_RECEIPT)->sole();
        $this->assertSame('R-'.$year.'-00001', $receipt->number_display);
        $this->assertSame('10000.00', $receipt->gross_total);
        $this->assertSame('0.00', $receipt->vat_amount);
        $this->assertSame('none', $receipt->vat_track);
        $this->assertSame($receipt->id, $sale->payments()->sole()->receipt_document_id);

        $html = $this->renderDocumentHtml($invoice);
        $this->assertStringContainsString('חשבונית עסקה', $html);
        $this->assertStringContainsString('עוסק פטור', $html);
        $this->assertStringContainsString('פטור ממס ערך מוסף', $html);
        $this->assertStringContainsString('₪10,000', $html);
        $this->assertStringContainsString('שולם במלואו', $html);

        $receiptHtml = $this->renderDocumentHtml($receipt);
        $this->assertStringContainsString('קבלה בגין תשלום — מזומן', $receiptHtml);
        $this->assertStringNotContainsString('שולם במלואו', $receiptHtml);

        // Cancelling an exempt sale credits the business invoice with zero VAT.
        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $sale), ['reason' => 'טעות בהקלדה'])
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHas('success', __('ui.flash.sale_cancelled', ['credit_note' => 'C-'.$year.'-00001']));

        $creditNote = $sale->documents()->where('type', Document::TYPE_CREDIT_NOTE)->sole();
        $this->assertSame('C-'.$year.'-00001', $creditNote->number_display);
        $this->assertSame($invoice->id, $creditNote->parent_id);
        $this->assertSame('exempt', $creditNote->vat_track);
        $this->assertSame('0.00', $creditNote->vat_amount);
        $this->assertSame('10000.00', $creditNote->gross_total);
        $this->assertTrue($invoice->fresh()->isCancelled());
        $this->assertSame(Document::STATUS_ISSUED, $receipt->fresh()->status);
        $this->assertSame('available', $sale->car->fresh()->status);

        $creditHtml = $this->renderDocumentHtml($creditNote);
        $this->assertStringContainsString('תעודת זיכוי', $creditHtml);
        $this->assertStringContainsString('חשבונית עסקה', $creditHtml);
        $this->assertStringContainsString('E-'.$year.'-00001', $creditHtml);
        $this->assertStringContainsString('עוסק פטור', $creditHtml);
    }

    public function test_numbering_is_gap_free_per_sequence_and_year(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        $year = (int) now()->year;

        $first = $this->completeSale($admin);
        $second = $this->completeSale($admin);
        $third = $this->completeSale($admin);

        $this->assertSame($year.'-000001', $first->primaryDocument()->number_display);
        $this->assertSame($year.'-000002', $second->primaryDocument()->number_display);
        $this->assertSame($year.'-000003', $third->primaryDocument()->number_display);

        // Cancelling issues a credit note on its own sequence and never
        // frees or reuses the cancelled invoice number.
        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $second), ['reason' => 'ביטול'])
            ->assertRedirect(route('admin.sales.index'))
            ->assertSessionHasNoErrors();

        $credit = $second->documents()->where('type', Document::TYPE_CREDIT_NOTE)->sole();
        $this->assertSame('C-'.$year.'-00001', $credit->number_display);

        $fourth = $this->completeSale($admin);
        $this->assertSame($year.'-000004', $fourth->primaryDocument()->number_display);

        $fifth = $this->completeSale($admin, [], [
            'payments' => [
                ['method' => 'cash', 'amount' => '40,000'],
                ['method' => 'check', 'amount' => '20,000'],
            ],
        ]);
        $this->assertSame($year.'-000005', $fifth->primaryDocument()->number_display);
        $receiptNumbers = $fifth->documents()->where('type', Document::TYPE_RECEIPT)->orderBy('number')->pluck('number_display')->all();
        $this->assertSame(['R-'.$year.'-00001', 'R-'.$year.'-00002'], $receiptNumbers);

        $this->assertDatabaseHas('document_sequences', ['year' => $year, 'type' => 'tax_invoice', 'last_number' => 5]);
        $this->assertDatabaseHas('document_sequences', ['year' => $year, 'type' => 'receipt', 'last_number' => 2]);
        $this->assertDatabaseHas('document_sequences', ['year' => $year, 'type' => 'credit_note', 'last_number' => 1]);

        $invoiceNumbers = Document::where('sequence_year', $year)
            ->whereIn('type', [Document::TYPE_TAX_INVOICE, Document::TYPE_TAX_INVOICE_RECEIPT])
            ->orderBy('number')
            ->pluck('number')
            ->all();
        $this->assertSame([1, 2, 3, 4, 5], $invoiceNumbers);

        // Numbers restart from 1 in the next calendar year.
        $this->travelTo(Carbon::create($year + 1, 1, 5, 10, 0));
        try {
            $nextYearSale = $this->completeSale($admin);
            $this->assertSame(($year + 1).'-000001', $nextYearSale->primaryDocument()->number_display);
            $this->assertSame($year + 1, $nextYearSale->primaryDocument()->sequence_year);
            $this->assertDatabaseHas('document_sequences', ['year' => $year + 1, 'type' => 'tax_invoice', 'last_number' => 1]);
        } finally {
            $this->travelBack();
        }

        $this->assertSame(9, Document::count());
        $this->assertSame(9, Document::pluck('number_display')->unique()->count());
    }

    public function test_admin_can_save_tax_settings_and_sees_the_tax_panel(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(route('admin.settings.tax'), false)
            ->assertSee('name="tax[business_type]"', false)
            ->assertSee('name="tax[business_number]"', false)
            ->assertSee('name="tax[vat_rate]"', false)
            ->assertSee('name="tax[allocation_threshold]"', false)
            ->assertSee(__('ui.admin.settings.tax_heading'))
            ->assertSee(__('ui.admin.settings.tax_missing_badge'))
            ->assertSee(__('ui.admin.settings.tax_notice'));

        $this->actingAs($admin)
            ->put(route('admin.settings.tax'), [
                'tax' => [
                    'business_type' => 'company',
                    'business_number' => '٠٣٤٥٦٧٨٩١',
                    'vat_rate' => '17.5',
                    'allocation_threshold' => '6,000',
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('ui.flash.tax_saved'));

        $this->assertSame('company', Setting::get('tax.business_type'));
        $this->assertSame('034567891', Setting::get('tax.business_number'));
        $this->assertSame('17.5', Setting::get('tax.vat_rate'));
        $this->assertSame('6000', Setting::get('tax.allocation_threshold'));
        $this->assertTrue(showroom_tax_ready());
        $this->assertSame(17.5, showroom_vat_rate());
        $this->assertSame(6000.0, showroom_allocation_threshold());
        $this->assertSame('ח.פ', showroom_business_number_label());

        $log = AuditLog::where('table_name', 'settings')
            ->where('action', 'UPDATE')
            ->where('user_name', $admin->name)
            ->latest('id')
            ->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('tax_updated', $log->description);
        $this->assertSame('licensed', $log->old_values['business_type']);
        $this->assertSame('', $log->old_values['business_number']);
        $this->assertSame('company', $log->new_values['business_type']);
        $this->assertSame('034567891', $log->new_values['business_number']);
        $this->assertEqualsWithDelta(17.5, $log->new_values['vat_rate'], 0.001);
        $this->assertEqualsWithDelta(6000.0, $log->new_values['allocation_threshold'], 0.001);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.settings.tax_ready_badge'));

        $this->actingAs($admin)
            ->put(route('admin.settings.tax'), [
                'tax' => [
                    'business_type' => 'partnership',
                    'business_number' => '123',
                    'vat_rate' => '150',
                    'allocation_threshold' => '-1',
                ],
            ])
            ->assertSessionHasErrors([
                'tax.business_type',
                'tax.business_number',
                'tax.vat_rate',
                'tax.allocation_threshold',
            ]);

        $this->assertSame('company', Setting::get('tax.business_type'));
        $this->assertSame('034567891', Setting::get('tax.business_number'));

        $this->actingAs($admin)
            ->put(route('admin.settings.tax'), ['tax' => []])
            ->assertSessionHasErrors([
                'tax.business_type',
                'tax.business_number',
                'tax.vat_rate',
                'tax.allocation_threshold',
            ]);

        // Only administrators may change the showroom's tax identity.
        $staff = User::factory()->create([
            'name' => 'Sales Staff',
            'email' => 'sales.staff@example.com',
            'username' => 'salesstaff',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->put(route('admin.settings.tax'), [
                'tax' => [
                    'business_type' => 'exempt',
                    'business_number' => '034567891',
                    'vat_rate' => '0',
                    'allocation_threshold' => '0',
                ],
            ])
            ->assertForbidden();
        $this->assertSame('company', Setting::get('tax.business_type'));
    }

    public function test_setup_wizard_requires_a_valid_business_identity(): void
    {
        $payload = [
            'admin' => [
                'name' => 'Dana Showroom',
                'email' => 'dana@example.com',
                'password' => 'StrongPass123',
                'password_confirmation' => 'StrongPass123',
            ],
            'showroom' => [
                'name' => 'Dana Motors',
                'tagline' => 'Drive with confidence',
                'locale' => 'he',
                'primary_color' => '#1E5AA8',
                'phone' => '052-123-4567',
                'email' => 'hello@danamotors.example',
                'city' => 'herzliya',
                'address' => '5 Hertsliya Road',
                'business_type' => 'bogus',
                'business_number' => '123',
            ],
        ];

        $this->from(route('setup.show'))
            ->post(route('setup.store'), $payload)
            ->assertRedirect(route('setup.show'))
            ->assertSessionHasErrors(['showroom.business_type', 'showroom.business_number'])
            ->assertSessionHasErrors([
                'showroom.business_number' => __('ui.validation.business_number'),
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertFalse(setup_is_complete());
        $this->assertSame('', showroom_business_number());
    }

    public function test_sale_car_and_sales_index_pages_expose_tax_workflow(): void
    {
        $admin = $this->admin();

        // Without a configured tax identity the sale form warns and links to settings.
        $this->actingAs($admin)
            ->get(route('admin.sales.create'))
            ->assertOk()
            ->assertSee('name="vat_track"', false)
            ->assertSee('name="purchase_price"', false)
            ->assertSee('name="customer_type"', false)
            ->assertSee('name="allocation_number"', false)
            ->assertSee('name="business_name"', false)
            ->assertSee('name="business_number"', false)
            ->assertSee(__('ui.admin.sales.tax_not_ready'))
            ->assertSee(route('admin.settings.index'), false);

        $this->configureTax();

        $this->actingAs($admin)
            ->get(route('admin.sales.create'))
            ->assertOk()
            ->assertSee(__('ui.admin.sales.tax_ready'))
            ->assertDontSee(__('ui.admin.sales.tax_not_ready'));

        Setting::put('tax.business_type', 'exempt');
        $this->actingAs($admin)
            ->get(route('admin.sales.create'))
            ->assertOk()
            ->assertSee(__('ui.admin.sales.exempt_note'));
        Setting::put('tax.business_type', 'licensed');

        // Build a completed sale, a partial sale, a cancelled sale, a business
        // sale missing its allocation number and a legacy sale with no documents.
        $paidSale = $this->completeSale($admin);
        $partialSale = $this->completeSale($admin, [], [
            'payments' => [['method' => 'cash', 'amount' => '40,000']],
        ]);
        $cancelledSale = $this->completeSale($admin);
        $businessSale = $this->completeSale($admin, [], [
            'customer_type' => 'business',
            'business_name' => 'Cohen Motors Ltd',
            'business_number' => $this->validIsraeliId('51512345'),
        ]);
        $legacySale = $this->completeSale($admin);
        $legacySale->documents()->delete();

        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $cancelledSale), ['reason' => 'ביטול לצורך בדיקה'])
            ->assertRedirect(route('admin.sales.index'));

        $response = $this->actingAs($admin)->get(route('admin.sales.index'));
        $response->assertOk();
        $response->assertSee(__('ui.admin.sales.heading'));
        $response->assertSee($paidSale->primaryDocument()->number_display);
        $response->assertSee($partialSale->primaryDocument()->number_display);
        $response->assertSee($businessSale->primaryDocument()->number_display);
        $response->assertSee(__('ui.admin.sales.completed_badge'));
        $response->assertSee(__('ui.admin.sales.cancelled_badge'));
        $response->assertSee(__('ui.admin.sales.no_document'));
        $response->assertSee(__('ui.admin.documents.allocation_missing_badge'));
        $response->assertSee(__('ui.documents.types.tax_invoice_receipt'));
        $response->assertSee(route('admin.sales.invoice', $paidSale), false);
        $response->assertSee(route('admin.sales.payments.store', $partialSale), false);
        $response->assertSee(route('admin.sales.cancel', $paidSale), false);
        $response->assertSee(route('admin.sales.issue-document', $legacySale), false);
        $response->assertSee('Cohen Motors Ltd');

        $indexed = collect($response->viewData('sales')->items());
        $this->assertCount(5, $indexed);

        // Searching by an issued document number finds its sale.
        $search = $this->actingAs($admin)->get(route('admin.sales.index', [
            'search' => $paidSale->primaryDocument()->number_display,
        ]));
        $search->assertOk();
        $found = collect($search->viewData('sales')->items());
        $this->assertCount(1, $found);
        $this->assertSame($paidSale->id, $found[0]->id);

        // Status filter separates cancelled sales.
        $cancelled = $this->actingAs($admin)->get(route('admin.sales.index', ['status' => 'cancelled']));
        $cancelled->assertOk();
        $cancelledItems = collect($cancelled->viewData('sales')->items());
        $this->assertCount(1, $cancelledItems);
        $this->assertSame($cancelledSale->id, $cancelledItems[0]->id);
    }

    public function test_documents_registry_stats_filters_export_and_pdf_endpoints(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        $year = (int) now()->year;
        $month = now()->format('Y-m');

        $businessId = $this->validIsraeliId('51512345');
        $paidSale = $this->completeSale($admin);
        $partialSale = $this->completeSale($admin, [], [
            'payments' => [['method' => 'cash', 'amount' => '40,000']],
        ]);
        $businessSale = $this->completeSale($admin, [], [
            'customer_type' => 'business',
            'business_name' => 'Cohen Motors Ltd',
            'business_number' => $businessId,
        ]);
        $allocatedSale = $this->completeSale($admin, [], [
            'customer_type' => 'business',
            'business_name' => 'Levi Holdings Ltd',
            'business_number' => $this->validIsraeliId('51412345'),
            'allocation_number' => '987654321',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.sales.index'))
            ->post(route('admin.sales.cancel', $paidSale), ['reason' => 'הלקוח ביטל'])
            ->assertRedirect(route('admin.sales.index'));

        $paidDoc = $paidSale->primaryDocument()->fresh();
        $partialDoc = $partialSale->primaryDocument();
        $businessDoc = $businessSale->primaryDocument();
        $allocatedDoc = $allocatedSale->primaryDocument();
        $receipt = $partialSale->documents()->where('type', Document::TYPE_RECEIPT)->sole();
        $creditNote = $paidSale->documents()->where('type', Document::TYPE_CREDIT_NOTE)->sole();

        $this->assertSame($year.'-000001', $paidDoc->number_display);
        $this->assertSame($year.'-000002', $partialDoc->number_display);
        $this->assertSame($year.'-000003', $businessDoc->number_display);
        $this->assertSame($year.'-000004', $allocatedDoc->number_display);
        $this->assertSame('C-'.$year.'-00001', $creditNote->number_display);

        $response = $this->actingAs($admin)->get(route('admin.documents.index'));
        $response->assertOk();
        $response->assertSee(__('ui.admin.documents.heading'));
        $response->assertSee(__('ui.admin.documents.export'));
        $response->assertSee($paidDoc->number_display);
        $response->assertSee($creditNote->number_display);
        $response->assertSee($businessDoc->number_display);
        $response->assertSee($allocatedDoc->number_display);
        $response->assertSee('Cohen Motors Ltd');
        $response->assertSee(__('ui.admin.documents.allocation_missing_badge'));
        $response->assertSee(__('ui.admin.documents.status_cancelled'));
        $response->assertSee(route('admin.documents.pdf', $paidDoc), false);
        $response->assertSee(route('admin.documents.pdf', [$paidDoc, 'copy' => 1]), false);
        $response->assertSee(route('admin.documents.export'), false);

        $stats = $response->viewData('stats');
        // 4 tax invoices/receipts + 1 receipt + 1 credit note = 6 documents.
        $this->assertSame(6, $stats['count']);
        // Cancelled tax invoice is excluded from the tax total; the other
        // three issued tax documents remain (118k + 118k + 118k).
        $this->assertEqualsWithDelta(354000.0, $stats['tax_total'], 0.001);
        // VAT of all 4 tax documents (4 * 18,000 = 72,000) minus the credit
        // note's 18,000 = 54,000.
        $this->assertEqualsWithDelta(54000.0, $stats['vat_total'], 0.001);
        $this->assertSame(1, $stats['allocation_missing']);

        // Type filter.
        $receipts = $this->actingAs($admin)->get(route('admin.documents.index', ['type' => 'receipt']));
        $receiptItems = collect($receipts->viewData('documents')->items());
        $this->assertCount(1, $receiptItems);
        $this->assertSame($receipt->id, $receiptItems[0]->id);

        // Status filter.
        $cancelled = $this->actingAs($admin)->get(route('admin.documents.index', ['status' => 'cancelled']));
        $cancelledItems = collect($cancelled->viewData('documents')->items());
        $this->assertCount(1, $cancelledItems);
        $this->assertSame($paidDoc->id, $cancelledItems[0]->id);

        $issued = $this->actingAs($admin)->get(route('admin.documents.index', ['status' => 'issued']));
        $this->assertCount(5, collect($issued->viewData('documents')->items()));

        // Search by document number, business name, business number and allocation number.
        foreach ([
            [$creditNote->number_display, $creditNote->id],
            ['Cohen Motors', $businessDoc->id],
            [$businessId, $businessDoc->id],
            ['987654321', $allocatedDoc->id],
        ] as [$term, $expectedId]) {
            $search = $this->actingAs($admin)->get(route('admin.documents.index', ['search' => $term]));
            $search->assertOk();
            $items = collect($search->viewData('documents')->items());
            $this->assertCount(1, $items, "Search for {$term} should match exactly one document.");
            $this->assertSame($expectedId, $items[0]->id);
        }

        // Month and date-range filters.
        $this->assertCount(6, collect(
            $this->actingAs($admin)->get(route('admin.documents.index', ['month' => $month]))->viewData('documents')->items()
        ));
        $this->assertCount(0, collect(
            $this->actingAs($admin)->get(route('admin.documents.index', ['month' => '2000-01']))->viewData('documents')->items()
        ));
        $today = now()->toDateString();
        $this->assertCount(6, collect(
            $this->actingAs($admin)->get(route('admin.documents.index', ['from' => $today, 'to' => $today]))->viewData('documents')->items()
        ));
        $this->assertCount(0, collect(
            $this->actingAs($admin)->get(route('admin.documents.index', ['to' => '2000-01-01']))->viewData('documents')->items()
        ));

        // CSV export for the month: BOM, Hebrew headers, snapshots and status.
        $csv = $this->actingAs($admin)->get(route('admin.documents.export', ['month' => $month]));
        $csv->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $csv->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $csv->headers->get('content-disposition'));
        $this->assertStringContainsString('tax-documents-'.$month.'.csv', (string) $csv->headers->get('content-disposition'));
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('סוג מסמך', $content);
        $this->assertStringContainsString('מספר מסמך', $content);
        $this->assertStringContainsString('מבוטל', $content);
        $this->assertStringContainsString($creditNote->number_display, $content);
        $this->assertStringContainsString('Cohen Motors Ltd', $content);
        $this->assertStringContainsString($businessId, $content);
        $this->assertStringContainsString('987654321', $content);
        $lines = array_values(array_filter(explode("\n", trim($content))));
        // Header + 6 documents.
        $this->assertCount(7, $lines);

        // CSV export respects filters.
        $filteredCsv = $this->actingAs($admin)->get(route('admin.documents.export', [
            'month' => $month,
            'type' => 'receipt',
        ]));
        $filteredLines = array_values(array_filter(explode("\n", trim($filteredCsv->streamedContent()))));
        $this->assertCount(2, $filteredLines);

        // Invalid export filters are rejected.
        $this->actingAs($admin)
            ->get(route('admin.documents.export', ['month' => 'not-a-month']))
            ->assertSessionHasErrors(['month']);

        // PDF endpoints serve the generated Hebrew PDF with a stable filename.
        $pdf = $this->actingAs($admin)->get(route('admin.documents.pdf', $paidDoc));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'inline; filename="document-'.$paidDoc->number_display.'.pdf"',
            (string) $pdf->headers->get('content-disposition')
        );
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $copyPdf = $this->actingAs($admin)->get(route('admin.documents.pdf', [$paidDoc, 'copy' => 1]));
        $copyPdf->assertOk();
        $copyPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'inline; filename="copy-'.$paidDoc->number_display.'.pdf"',
            (string) $copyPdf->headers->get('content-disposition')
        );
        $this->assertStringStartsWith('%PDF', $copyPdf->getContent());

        // Copy/original badge in the rendered Hebrew template.
        $originalHtml = $this->renderDocumentHtml($paidDoc);
        $this->assertStringContainsString('מקור', $originalHtml);
        $this->assertStringNotContainsString('העתק', $originalHtml);
        $copyHtml = view('admin.documents.pdf', app(DocumentPdf::class)->viewData($paidDoc, true))->render();
        $this->assertStringContainsString('העתק', $copyHtml);
        $this->assertStringContainsString('פרטי המוכר', $originalHtml);
        $this->assertStringContainsString('פרטי הלקוח', $originalHtml);
        $this->assertStringContainsString('פרטי הרכב', $originalHtml);
        $this->assertStringContainsString('034567891', $originalHtml);
        $this->assertStringContainsString('118,000', $originalHtml);
        $this->assertStringContainsString('18,000', $originalHtml);

        // PDF rendering restores the request locale after forcing Hebrew.
        app()->setLocale('ar');
        try {
            $rendered = app(DocumentPdf::class)->render($allocatedDoc);
            $this->assertStringStartsWith('%PDF', $rendered);
            $this->assertSame('ar', app()->getLocale());
        } finally {
            app()->setLocale('he');
        }
    }

    public function test_api_sale_issues_documents_and_never_exposes_the_license_plate(): void
    {
        $admin = $this->admin();
        $this->configureTax();
        $year = (int) now()->year;
        Sanctum::actingAs($admin);

        $car = $this->car(['license_plate' => '12-345-67']);
        $customer = $this->customer(['full_name' => 'API Buyer']);

        $response = $this->postJson('/api/v1/sales', [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'vat_track' => 'standard',
            'payments' => [
                ['method' => 'bank_transfer', 'amount' => '118,000', 'reference' => 'WIRE-1'],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.vat_track', 'standard');
        $response->assertJsonPath('data.status', 'completed');
        $response->assertJsonPath('data.documents.0.type', Document::TYPE_TAX_INVOICE_RECEIPT);
        $response->assertJsonPath('data.documents.0.number', $year.'-000001');
        $response->assertJsonPath('data.documents.0.vat_amount', 18000);
        $response->assertJsonPath('data.documents.0.allocation_status', Document::ALLOCATION_NOT_REQUIRED);
        $response->assertJsonPath('data.documents.0.is_cancelled', false);
        $response->assertJsonMissingPath('data.documents.0.car_snapshot');
        $this->assertStringNotContainsString('12-345-67', $response->getContent());
        $this->assertStringNotContainsString('license_plate', $response->getContent());

        $sale = Sale::where('car_id', $car->id)->firstOrFail();
        $this->assertSame('standard', $sale->vat_track);
        $this->assertSame(1, $sale->documents()->count());
        $doc = $sale->documents()->sole();
        $this->assertSame('12-345-67', $doc->car_snapshot['license_plate']);

        // Listing and showing sales return the document summary, no plate.
        $index = $this->getJson('/api/v1/sales');
        $index->assertOk();
        $index->assertJsonPath('data.items.0.documents.0.number', $year.'-000001');
        $this->assertStringNotContainsString('12-345-67', $index->getContent());

        $show = $this->getJson('/api/v1/sales/'.$sale->id);
        $show->assertOk();
        $show->assertJsonPath('data.documents.0.type', Document::TYPE_TAX_INVOICE_RECEIPT);
        $this->assertStringNotContainsString('12-345-67', $show->getContent());

        // Car endpoints never expose the plate either.
        $publicCar = $this->getJson('/api/v1/cars/'.$car->id);
        $publicCar->assertOk();
        $this->assertStringNotContainsString('12-345-67', $publicCar->getContent());

        // Business-customer validation through the API.
        $secondCar = $this->car(['license_plate' => '99-888-77']);
        $basePayload = [
            'car_id' => $secondCar->id,
            'customer_id' => $customer->id,
            'sale_price' => '118,000',
            'discount' => '0',
            'payments' => [['method' => 'cash', 'amount' => '118,000']],
        ];

        $this->postJson('/api/v1/sales', array_merge($basePayload, [
            'customer_type' => 'business',
        ]))->assertStatus(422)->assertJsonValidationErrors(['business_name', 'business_number']);

        $this->postJson('/api/v1/sales', array_merge($basePayload, [
            'customer_type' => 'business',
            'business_name' => 'Cohen Motors Ltd',
            'business_number' => '123',
        ]))->assertStatus(422)->assertJsonValidationErrors(['business_number']);

        $this->postJson('/api/v1/sales', array_merge($basePayload, [
            'customer_type' => 'business',
            'business_name' => 'Cohen Motors Ltd',
            'business_number' => $this->validIsraeliId('51512345'),
            'allocation_number' => '12',
        ]))->assertStatus(422)->assertJsonValidationErrors(['allocation_number']);

        $this->assertSame('available', $secondCar->fresh()->status);
        $this->assertSame(1, Sale::count());

        // A valid business sale above the threshold without allocation is
        // issued with allocation_status=missing and shown in the API.
        $businessId = $this->validIsraeliId('51512345');
        $businessResponse = $this->postJson('/api/v1/sales', array_merge($basePayload, [
            'customer_type' => 'business',
            'business_name' => 'Cohen Motors Ltd',
            'business_number' => ' 515-123-45'.$businessId[8],
        ]));

        $businessResponse->assertCreated();
        $businessResponse->assertJsonPath('data.vat_track', 'standard');
        $businessResponse->assertJsonPath('data.documents.0.number', $year.'-000002');
        $businessResponse->assertJsonPath('data.documents.0.allocation_status', Document::ALLOCATION_MISSING);
        $businessSale = Sale::where('car_id', $secondCar->id)->firstOrFail();
        $businessDoc = $businessSale->primaryDocument();
        $this->assertSame('business', $businessDoc->customer_snapshot['entity_type']);
        $this->assertSame('Cohen Motors Ltd', $businessDoc->customer_snapshot['business_name']);
        $this->assertSame($businessId, $businessDoc->customer_snapshot['business_number']);

        $this->assertSame('business', $customer->fresh()->entity_type);
        $this->assertSame($businessId, $customer->fresh()->business_number);

        // Margin track requires a purchase price when none is recorded, in
        // the API as well as the admin form.
        $privateCar = $this->car(['purchased_from' => 'private', 'cost_price' => null]);
        $this->postJson('/api/v1/sales', [
            'car_id' => $privateCar->id,
            'customer_id' => $customer->id,
            'sale_price' => '100,000',
            'vat_track' => 'margin',
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('ui.admin.sales.purchase_price_required'));

        $this->assertSame('available', $privateCar->fresh()->status);

        // A private-purchase car with a recorded cost defaults to margin.
        $marginCar = $this->car([
            'purchased_from' => 'private',
            'cost_price' => 70000,
            'license_plate' => '55-444-33',
        ]);
        $marginResponse = $this->postJson('/api/v1/sales', [
            'car_id' => $marginCar->id,
            'customer_id' => $customer->id,
            'sale_price' => '100,000',
            'payments' => [['method' => 'cash', 'amount' => '100,000']],
        ]);
        $marginResponse->assertCreated();
        $marginResponse->assertJsonPath('data.vat_track', 'margin');
        $marginResponse->assertJsonPath('data.documents.0.type', Document::TYPE_TAX_INVOICE_RECEIPT);
        $marginResponse->assertJsonPath('data.documents.0.number', $year.'-000003');
        $marginResponse->assertJsonPath('data.documents.0.gross_total', 100000);
        $marginResponse->assertJsonPath('data.documents.0.vat_amount', 4576.27);
        $this->assertStringNotContainsString('55-444-33', $marginResponse->getContent());

        $marginSale = Sale::where('car_id', $marginCar->id)->firstOrFail();
        $this->assertSame('margin', $marginSale->vat_track);
        $this->assertSame('70000.00', $marginSale->purchase_price);
        $marginDoc = $marginSale->primaryDocument();
        $this->assertSame('margin', $marginDoc->vat_track);
        $this->assertSame('70000.00', $marginDoc->margin_purchase);
        $this->assertSame('30000.00', $marginDoc->margin_gross);
    }
}
