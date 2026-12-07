<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\SaleResource;
use App\Models\Customer;
use App\Models\Sale;
use App\Rules\IsraeliId;
use App\Services\SaleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class SaleController extends ApiController
{
    public function __construct(private SaleService $sales) {}

    public function index(Request $request)
    {
        $sales = Sale::query()
            ->with(['car.brand', 'customer', 'user', 'payments'])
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
            ->latest('sale_date')
            ->latest('id')
            ->paginate((int) $request->query('per_page', 15));

        return $this->paginated($sales, SaleResource::class);
    }

    public function show(Sale $sale)
    {
        return $this->ok(new SaleResource($sale->load(['car.brand', 'customer', 'user', 'payments'])));
    }

    public function store(Request $request)
    {
        $request->merge([
            'sale_price' => parse_number($request->input('sale_price')),
            'discount' => parse_number($request->input('discount')) ?? 0,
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
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required', 'in:cash,bank_transfer,check,installment,financing,card'],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['nullable', 'in:cash,bank_transfer,check,installment,financing,card'],
            'notes' => ['nullable', 'string'],
        ]);

        $customer = Customer::find($data['customer_id'] ?? null)
            ?? Customer::where('national_id', normalize_national_id($data['national_id'] ?? ''))->first();

        if (! $customer) {
            return $this->fail(__('ui.admin.sales.customer_not_found'), 422);
        }

        $data['customer_id'] = $customer->id;

        try {
            $sale = $this->sales->createSale($data, $request->user()->id);
        } catch (QueryException $e) {
            $message = str_contains($e->getMessage(), 'not available')
                ? 'This car is not available for sale.'
                : 'Unable to complete the sale: '.$e->errorInfo[2];

            return $this->fail($message, 422);
        }

        return $this->ok(new SaleResource($sale), 'Sale completed successfully', 201);
    }
}
