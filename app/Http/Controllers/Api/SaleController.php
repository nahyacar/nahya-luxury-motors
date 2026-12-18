<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\SaleResource;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Rules\BusinessNumber;
use App\Rules\IsraeliId;
use App\Services\SaleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends ApiController
{
    public function __construct(private SaleService $sales) {}

    public function index(Request $request)
    {
        $sales = Sale::query()
            ->with(['car.brand', 'customer', 'user', 'payments', 'documents'])
            ->when($request->query('search'), function ($q, $term) {
                $q->where(function ($inner) use ($term) {
                    $inner->where('invoice_no', 'like', "%{$term}%")
                        ->orWhereHas('customer', function ($c) use ($term) {
                            $c->where('full_name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', '%'.normalize_phone($term).'%')
                                ->orWhere('national_id', 'like', '%'.normalize_national_id($term).'%');
                        })
                        ->orWhereHas('car', fn ($c) => $c->where('title', 'like', "%{$term}%"));
                });
            })
            ->when($request->query('payment_status'), fn ($q, $v) => $q->where('payment_status', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest('sale_date')
            ->latest('id')
            ->paginate((int) $request->query('per_page', 15));

        return $this->paginated($sales, SaleResource::class);
    }

    public function show(Sale $sale)
    {
        return $this->ok(new SaleResource($sale->load(['car.brand', 'customer', 'user', 'payments', 'documents'])));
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
            'notes' => ['nullable', 'string'],
        ], [
            'allocation_number.regex' => __('ui.validation.allocation_number'),
            'business_name.required_if' => __('ui.validation.business_name_required'),
            'business_number.required_if' => __('ui.validation.business_number_required'),
        ]);

        $customer = Customer::find($data['customer_id'] ?? null)
            ?? Customer::where('national_id', normalize_national_id($data['national_id'] ?? ''))->first();

        if (! $customer) {
            return $this->fail(__('ui.admin.sales.customer_not_found'), 422);
        }

        $data['customer_id'] = $customer->id;
        $data['customer_type'] = $data['customer_type'] ?? ($customer->isBusiness() ? 'business' : 'private');

        $car = Car::findOrFail($data['car_id']);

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
                return $this->fail(__('ui.admin.sales.purchase_price_required'), 422, ['purchase_price' => [__('ui.admin.sales.purchase_price_required')]]);
            }

            $data['purchase_price'] = round((float) $purchasePrice, 2);
        }

        if ($data['customer_type'] === 'business') {
            $businessName = trim((string) ($data['business_name'] ?? '')) ?: trim((string) $customer->business_name);
            $businessNumber = preg_replace(
                '/\D+/',
                '',
                to_western_digits((string) ($data['business_number'] ?? $customer->business_number ?? ''))
            );

            if ($businessName === '') {
                return $this->fail(__('ui.admin.sales.business_details_required'), 422, ['business_name' => [__('ui.admin.sales.business_details_required')]]);
            }

            if (! is_valid_israeli_id($businessNumber)) {
                return $this->fail(__('ui.validation.business_number'), 422, ['business_number' => [__('ui.validation.business_number')]]);
            }

            $data['business_name'] = $businessName;
            $data['business_number'] = $businessNumber;
        }

        try {
            $sale = $this->sales->createSale($data, $request->user()->id);
        } catch (ValidationException $e) {
            return $this->fail(collect($e->errors())->flatten()->first() ?? 'Invalid sale data', 422);
        } catch (QueryException $e) {
            $message = str_contains($e->getMessage(), 'not available')
                ? 'This car is not available for sale.'
                : 'Unable to complete the sale: '.$e->errorInfo[2];

            return $this->fail($message, 422);
        }

        return $this->ok(new SaleResource($sale), 'Sale completed successfully', 201);
    }
}
