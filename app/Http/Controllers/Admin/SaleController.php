<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Sale;
use App\Rules\BusinessNumber;
use App\Rules\IsraeliId;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use App\Services\DocumentIssuer;
use App\Services\DocumentPdf;
use App\Services\InvoicePdf;
use App\Services\SaleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function __construct(
        private SaleService $sales,
        private InvoicePdf $invoices,
        private DocumentIssuer $documents,
        private DocumentPdf $documentPdf,
    ) {}

    public function index(Request $request)
    {
        $sales = Sale::with(['car.brand', 'customer', 'user', 'payments.receipt', 'documents'])
            ->when($request->query('search'), function ($q, $term) {
                $q->where(function ($inner) use ($term) {
                    $inner->where('invoice_no', 'like', "%{$term}%")
                        ->orWhereHas('documents', fn ($d) => $d->where('number_display', 'like', "%{$term}%"))
                        ->orWhereHas('customer', function ($c) use ($term) {
                            $c->where('full_name', 'like', "%{$term}%")
                                ->orWhere('business_name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', '%'.normalize_phone($term).'%')
                                ->orWhere('national_id', 'like', '%'.normalize_national_id($term).'%');
                        })
                        ->orWhereHas('car', fn ($c) => $c->where('title', 'like', "%{$term}%"));
                });
            })
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('sale_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.sales.index', compact('sales'));
    }

    public function create()
    {
        return view('admin.sales.create', [
            'cars' => Car::with('brand')->where('status', 'available')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'sale_price' => parse_number($request->input('sale_price')),
            'discount' => parse_number($request->input('discount')) ?? 0,
            'purchase_price' => $request->filled('purchase_price')
                ? parse_number($request->input('purchase_price'))
                : null,
            'business_number' => $request->filled('business_number')
                ? preg_replace('/\D+/', '', to_western_digits((string) $request->input('business_number')))
                : null,
            'allocation_number' => $request->filled('allocation_number')
                ? preg_replace('/\D+/', '', to_western_digits((string) $request->input('allocation_number')))
                : null,
            'payments' => collect($request->input('payments', []))
                ->map(fn ($payment) => [
                    'method' => $payment['method'] ?? null,
                    'amount' => parse_number($payment['amount'] ?? null),
                    'reference' => $payment['reference'] ?? null,
                ])
                ->filter(fn ($payment) => $payment['method'] && $payment['amount'] !== null)
                ->values()
                ->all(),
        ]);

        $data = $request->validate([
            'car_id' => ['required', 'exists:cars,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'national_id' => ['nullable', 'string', new IsraeliId],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat_track' => ['nullable', Rule::in(['standard', 'margin', 'exempt'])],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'customer_type' => ['nullable', Rule::in(['private', 'business'])],
            'business_name' => ['nullable', 'required_if:customer_type,business', 'string', 'max:160'],
            'business_number' => ['nullable', 'required_if:customer_type,business', 'string', new BusinessNumber],
            'allocation_number' => ['nullable', 'regex:/^\d{9}$/'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required', 'in:cash,bank_transfer,check,installment,financing,card'],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['nullable', 'in:cash,bank_transfer,check,installment,financing,card'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'allocation_number.regex' => __('ui.validation.allocation_number'),
            'business_name.required_if' => __('ui.validation.business_name_required'),
            'business_number.required_if' => __('ui.validation.business_number_required'),
        ]);

        $customer = Customer::find($data['customer_id'] ?? null)
            ?? Customer::where('national_id', normalize_national_id($data['national_id'] ?? ''))->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'national_id' => __('ui.admin.sales.customer_not_found'),
            ]);
        }

        $car = Car::findOrFail($data['car_id']);
        $data['customer_id'] = $customer->id;

        if (showroom_business_type() === 'exempt') {
            $data['vat_track'] = 'exempt';
        } elseif (! in_array($data['vat_track'] ?? null, ['standard', 'margin'], true)) {
            $data['vat_track'] = $car->purchased_from === 'private' && $car->cost_price !== null
                ? 'margin'
                : 'standard';
        }

        if ($data['vat_track'] === 'margin') {
            $purchasePrice = $data['purchase_price'] ?? $car->cost_price;

            if ($purchasePrice === null || $purchasePrice === '') {
                throw ValidationException::withMessages([
                    'purchase_price' => __('ui.admin.sales.purchase_price_required'),
                ]);
            }

            $data['purchase_price'] = round((float) $purchasePrice, 2);
        }

        $total = (float) $data['sale_price'] - (float) ($data['discount'] ?? 0);

        if ($total < 0) {
            throw ValidationException::withMessages([
                'discount' => __('ui.admin.sales.discount_exceeds_price'),
            ]);
        }

        $paid = collect($data['payments'] ?? [])->sum('amount');

        if ($paid > $total + 0.01) {
            throw ValidationException::withMessages([
                'payments' => __('ui.admin.sales.payments_exceed_total'),
            ]);
        }

        $data['customer_type'] = $data['customer_type'] ?? ($customer->isBusiness() ? 'business' : 'private');

        if ($data['customer_type'] === 'business') {
            $businessName = trim((string) ($data['business_name'] ?? '')) ?: trim((string) $customer->business_name);
            $businessNumber = preg_replace(
                '/\D+/',
                '',
                to_western_digits((string) ($data['business_number'] ?? $customer->business_number ?? ''))
            );

            if ($businessName === '' || ! is_valid_israeli_id($businessNumber)) {
                throw ValidationException::withMessages([
                    'business_number' => $businessName === ''
                        ? __('ui.admin.sales.business_details_required')
                        : __('ui.validation.business_number'),
                ]);
            }

            $data['business_name'] = $businessName;
            $data['business_number'] = $businessNumber;
        }

        try {
            $sale = $this->sales->createSale($data, $request->user()->id);
        } catch (QueryException $e) {
            $message = str_contains($e->getMessage(), 'not available')
                ? __('ui.flash.sale_unavailable')
                : __('ui.flash.sale_failed', ['error' => $e->errorInfo[2] ?? 'Unknown error']);

            return back()->withInput()->with('error', $message);
        }

        $document = $sale->primaryDocument();

        return redirect()->route('admin.sales.index')
            ->with('success', __('ui.flash.sale_completed', [
                'invoice' => $document?->number_display ?? $sale->invoice_no,
            ]))
            ->with('sale_customer_id', $customer->id);
    }

    public function invoice(Sale $sale)
    {
        $document = $sale->primaryDocument();

        if ($document) {
            return $this->documentPdf->response($document);
        }

        // Legacy sales created before legal documents existed keep their
        // original invoice rendering untouched.
        return $this->invoices->response($sale);
    }

    public function storePayment(Request $request, Sale $sale)
    {
        $request->merge([
            'amount' => parse_number($request->input('amount')),
        ]);

        $data = $request->validate([
            'method' => ['required', 'in:cash,bank_transfer,check,installment,financing,card'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        $payment = $this->sales->addPayment($sale, $data, $request->user()->id);

        $message = $payment->receipt
            ? __('ui.flash.payment_recorded', ['receipt' => $payment->receipt->number_display])
            : __('ui.flash.payment_recorded_plain');

        return back()->with('success', $message);
    }

    public function cancel(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            $reason = __('ui.documents.cancel_reason_manual', [], 'he');
        }

        $note = $this->sales->cancelSale($sale, $reason, $request->user()->id);

        return back()->with('success', __('ui.flash.sale_cancelled', ['credit_note' => $note->number_display]));
    }

    /**
     * Issue a proper tax document for a legacy sale that predates the
     * document system. It gets today's date and its own new number; the
     * legacy invoice reference stays untouched.
     */
    public function issueDocument(Request $request, Sale $sale)
    {
        if (! showroom_tax_ready()) {
            return back()->with('error', __('ui.flash.tax_not_configured'));
        }

        if ($sale->primaryDocument()) {
            return back()->with('error', __('ui.flash.document_exists'));
        }

        $document = DB::transaction(function () use ($sale, $request) {
            $sale->load(['car.brand', 'customer', 'user', 'payments']);

            return $this->documents->issueForSale($sale, [], $request->user()->id);
        });

        ActivityLogger::log(
            'CREATE',
            'documents',
            $document->id,
            null,
            ['type' => $document->type, 'number' => $document->number_display],
            'ui.activity.descriptions.document_issued',
            ['number' => $document->number_display, 'invoice' => $sale->invoice_no],
        );

        return back()->with('success', __('ui.flash.document_issued', ['number' => $document->number_display]));
    }

    public function lookupCustomer(Request $request)
    {
        $nationalId = normalize_national_id($request->query('national_id'));
        $customer = Customer::where('national_id', $nationalId)->first();

        if (! $customer) {
            return response()->json(['found' => false], 404);
        }

        return response()->json([
            'found' => true,
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'national_id' => $customer->national_id,
                'city' => $customer->city,
                'address' => $customer->address,
                'entity_type' => $customer->entity_type ?? 'private',
                'business_name' => $customer->business_name,
                'business_number' => $customer->business_number,
            ],
        ]);
    }

    public function quickStoreCustomer(Request $request)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'national_id' => normalize_national_id($request->input('national_id')),
            'business_number' => $request->filled('business_number')
                ? preg_replace('/\D+/', '', to_western_digits((string) $request->input('business_number')))
                : null,
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'national_id' => ['required', 'string', new IsraeliId, 'unique:customers,national_id'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'entity_type' => ['nullable', Rule::in(['private', 'business'])],
            'business_name' => ['nullable', 'required_if:entity_type,business', 'string', 'max:160'],
            'business_number' => ['nullable', 'required_if:entity_type,business', 'string', new BusinessNumber],
        ], [
            'business_name.required_if' => __('ui.validation.business_name_required'),
            'business_number.required_if' => __('ui.validation.business_number_required'),
        ]);

        $data['entity_type'] = $data['entity_type'] ?? 'private';
        $customer = Customer::create($data);

        ActivityLogger::log(
            'CREATE',
            'customers',
            $customer->id,
            null,
            $customer->only(['full_name', 'phone', 'national_id', 'city', 'address']),
            'ui.activity.descriptions.customer_created', ['name' => $customer->full_name],
        );

        return response()->json([
            'found' => true,
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'national_id' => $customer->national_id,
                'city' => $customer->city,
                'address' => $customer->address,
                'entity_type' => $customer->entity_type,
                'business_name' => $customer->business_name,
                'business_number' => $customer->business_number,
            ],
        ], 201);
    }
}
