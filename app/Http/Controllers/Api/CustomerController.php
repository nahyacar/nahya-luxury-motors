<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Rules\IsraeliId;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends ApiController
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->withCount('sales')
            ->search($request->query('search'))
            ->latest()
            ->paginate((int) $request->query('per_page', 15));

        return $this->paginated($customers, CustomerResource::class);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $customer = Customer::create($data);

        ActivityLogger::log(
            'CREATE',
            'customers',
            $customer->id,
            null,
            $customer->only(['full_name', 'phone', 'national_id', 'email', 'city']),
            'ui.activity.descriptions.customer_created', ['name' => $customer->full_name],
        );

        return $this->ok(new CustomerResource($customer), 'Customer created', 201);
    }

    public function show(Customer $customer)
    {
        $customer->load(['sales.car.brand']);

        return $this->ok(new CustomerResource($customer));
    }

    public function update(Request $request, Customer $customer)
    {
        $old = $customer->only(['full_name', 'phone', 'national_id', 'email', 'city']);
        $customer->update($this->validated($request, $customer));

        ActivityLogger::log(
            'UPDATE',
            'customers',
            $customer->id,
            $old,
            $customer->only(['full_name', 'phone', 'national_id', 'email', 'city']),
            'ui.activity.descriptions.customer_updated', ['name' => $customer->full_name],
        );

        return $this->ok(new CustomerResource($customer), 'Customer updated');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->sales()->exists()) {
            return $this->fail('This customer has sales records and cannot be deleted.', 409);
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

        return $this->ok(null, 'Customer deleted');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'national_id' => normalize_national_id($request->input('national_id')),
        ]);

        return $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'national_id' => [
                'required',
                'string',
                new IsraeliId,
                Rule::unique('customers', 'national_id')->ignore($customer?->id),
            ],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
