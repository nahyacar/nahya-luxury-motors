<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Notifications\SaleThankYou;
use App\Rules\IsraeliId;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use App\Services\InvoicePdf;
use App\Services\SaleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaleController extends Controller
{
    public function __construct(
        private SaleService $sales,
        private InvoicePdf $invoices,
    ) {}

    public function index(Request $request)
    {
        $sales = Sale::with(['car.brand', 'customer', 'user', 'payments'])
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
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::find($data['customer_id'] ?? null)
            ?? Customer::where('national_id', normalize_national_id($data['national_id'] ?? ''))->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'national_id' => __('ui.admin.sales.customer_not_found'),
            ]);
        }

        $data['customer_id'] = $customer->id;
        $total = (float) $data['sale_price'] - (float) ($data['discount'] ?? 0);
        $paid = collect($data['payments'] ?? [])->sum('amount');

        if ($paid > $total + 0.01) {
            throw ValidationException::withMessages([
                'payments' => __('ui.admin.sales.payments_exceed_total'),
            ]);
        }

        try {
            $sale = $this->sales->createSale($data, $request->user()->id);
        } catch (QueryException $e) {
            $message = str_contains($e->getMessage(), 'not available')
                ? __('ui.flash.sale_unavailable')
                : __('ui.flash.sale_failed', ['error' => $e->errorInfo[2] ?? 'Unknown error']);

            return back()->withInput()->with('error', $message);
        }

        return redirect()->route('admin.sales.index')
            ->with('success', __('ui.flash.sale_completed', ['invoice' => $sale->invoice_no]))
            ->with('sale_customer_id', $customer->id);
    }

    public function invoice(Sale $sale)
    {
        return $this->invoices->response($sale);
    }

    /**
     * Re-send the thank-you email for an existing sale (for example when the
     * original delivery failed or the customer asks for another copy).
     */
    public function resendThankYou(Sale $sale)
    {
        $sale->loadMissing(['car.brand', 'customer', 'payments']);

        $customer = $sale->customer;

        if (! $customer || ! filled($customer->email)) {
            return back()->with('error', __('ui.flash.thank_you_no_email'));
        }

        if (config('mail.default') === 'log') {
            return back()->with('error', __('ui.flash.mail_not_configured'));
        }

        try {
            $customer->notify(new SaleThankYou($sale, ['mail']));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('ui.flash.thank_you_failed', ['error' => $e->getMessage()]));
        }

        return back()->with('success', __('ui.flash.thank_you_sent', ['email' => $customer->email]));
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
            ],
        ]);
    }

    public function quickStoreCustomer(Request $request)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'national_id' => normalize_national_id($request->input('national_id')),
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'national_id' => ['required', 'string', new IsraeliId, 'unique:customers,national_id'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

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
            ],
        ], 201);
    }
}
