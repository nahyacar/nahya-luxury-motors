<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale;
use App\Rules\IsraeliId;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->withCount('sales')
            ->withSum('sales', 'total_amount')
            ->search($request->query('search'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(Customer $customer)
    {
        $customer->load([
            'sales' => fn ($query) => $query
                ->with(['car.brand', 'user', 'payments'])
                ->latest('sale_date')
                ->latest('id'),
        ]);

        $sales = $customer->sales;
        $total = (float) $sales->sum('total_amount');
        $paid = (float) $sales->sum(fn (Sale $sale) => (float) $sale->payments->sum('amount'));

        $summary = [
            'count' => $sales->count(),
            'total' => $total,
            'paid' => $paid,
            'remaining' => max(0, $total - $paid),
        ];

        return view('admin.customers.show', compact('customer', 'sales', 'summary'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'national_id' => normalize_national_id($request->input('national_id')),
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'national_id' => ['required', 'string', new IsraeliId, 'unique:customers,national_id'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::create($data);

        ActivityLogger::log(
            'CREATE',
            'customers',
            $customer->id,
            null,
            $customer->only(['full_name', 'phone', 'national_id', 'email', 'city']),
            'ui.activity.descriptions.customer_created', ['name' => $customer->full_name],
        );

        return back()->with('success', __('ui.flash.customer_created'));
    }

    public function update(Request $request, Customer $customer)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'national_id' => normalize_national_id($request->input('national_id')),
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'national_id' => ['required', 'string', new IsraeliId, Rule::unique('customers', 'national_id')->ignore($customer->id)],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = $customer->only(['full_name', 'email', 'phone', 'national_id', 'city', 'address', 'notes']);
        $customer->update($data);

        ActivityLogger::log(
            'UPDATE',
            'customers',
            $customer->id,
            $before,
            $customer->only(['full_name', 'email', 'phone', 'national_id', 'city', 'address', 'notes']),
            'ui.activity.descriptions.customer_updated', ['name' => $customer->full_name],
        );

        return redirect()
            ->route('admin.customers.show', $customer)
            ->with('success', __('ui.flash.customer_updated'));
    }

    public function destroy(Customer $customer)
    {
        if ($customer->sales()->exists()) {
            return back()->with('error', __('ui.flash.customer_delete_blocked'));
        }

        $data = $customer->only(['full_name', 'phone', 'national_id']);
        $customer->delete();

        ActivityLogger::log(
            'DELETE',
            'customers',
            $customer->id,
            $data,
            null,
            'ui.activity.descriptions.customer_deleted', ['name' => $data['full_name'] ?? ''],
        );

        return back()->with('success', __('ui.flash.customer_deleted'));
    }
}
