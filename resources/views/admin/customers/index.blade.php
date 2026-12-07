@extends('layouts.admin')

@section('title', __('ui.admin.customers.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.customers.heading') }}</h1>
            <p>{{ __('ui.admin.customers.count', ['count' => $customers->total()]) }}</p>
        </div>
    </div>

    <div class="panel-grid">
        <div class="panel">
            <h2>{{ __('ui.admin.customers.add_title') }}</h2>

            <form method="POST" action="{{ route('admin.customers.store') }}">
                @csrf
                <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
                    <div class="field">
                        <label>{{ __('ui.admin.customers.full_name') }} *</label>
                        <input type="text" name="full_name" class="input" value="{{ old('full_name') }}" required>
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.phone') }} *</label>
                        <input type="text" name="phone" class="input" value="{{ old('phone') }}" placeholder="05xxxxxxxx" required>
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.email') }}</label>
                        <input type="email" name="email" class="input" value="{{ old('email') }}">
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.national_id') }} *</label>
                        <input type="text" name="national_id" class="input" inputmode="numeric" value="{{ old('national_id') }}" placeholder="000000000" required>
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.city') }}</label>
                        <input type="text" name="city" class="input" value="{{ old('city') }}">
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.address') }}</label>
                        <input type="text" name="address" class="input" value="{{ old('address') }}">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-gold">{{ __('ui.admin.customers.add') }}</button>
                </div>
            </form>
        </div>

        <div class="panel">
            <h2>{{ __('ui.admin.customers.note_title') }}</h2>
            <p class="muted">
                {{ __('ui.admin.customers.note_1') }}
                <a href="{{ route('admin.sales.create') }}" style="color: var(--gold);">{{ __('ui.admin.customers.note_link') }}</a>.
                {{ __('ui.admin.customers.note_2') }}
            </p>
            <div class="stats-grid" style="grid-template-columns: 1fr 1fr; margin-top: 18px;">
                <div class="stat-card">
                    <div class="label">{{ __('ui.admin.customers.total') }}</div>
                    <div class="value">{{ $customers->total() }}</div>
                </div>
                <div class="stat-card">
                    <div class="label">{{ __('ui.admin.customers.with_purchases') }}</div>
                    <div class="value">{{ $customers->getCollection()->where('sales_count', '>', 0)->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" class="panel" style="display: grid; grid-template-columns: 3fr 1fr; gap: 12px; align-items: end;">
        <div class="field">
            <label>{{ __('ui.common.search') }}</label>
            <input type="text" name="search" class="input" value="{{ request('search') }}" placeholder="{{ __('ui.admin.customers.search_placeholder') }}">
        </div>
        <button type="submit" class="btn btn-outline">{{ __('ui.common.search') }}</button>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('ui.common.customer') }}</th>
                    <th>{{ __('ui.admin.customers.national_id') }}</th>
                    <th>{{ __('ui.admin.customers.phone') }}</th>
                    <th>{{ __('ui.admin.customers.city') }}</th>
                    <th>{{ __('ui.admin.customers.purchases_count') }}</th>
                    <th>{{ __('ui.admin.customers.purchases_total') }}</th>
                    <th>{{ __('ui.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td>
                            <a href="{{ route('admin.customers.show', $customer) }}"><strong>{{ $customer->full_name }}</strong></a>
                            <div class="muted text-sm">{{ $customer->email }}</div>
                        </td>
                        <td dir="ltr" style="text-align: start;">{{ $customer->national_id ?: __('ui.common.na') }}</td>
                        <td dir="ltr" style="text-align: start;">{{ $customer->phone }}</td>
                        <td>{{ $customer->city ?: __('ui.common.na') }}</td>
                        <td>{{ $customer->sales_count }}</td>
                        <td>{{ money($customer->sales_sum_total_amount ?? 0) }}</td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline btn-sm">{{ __('ui.admin.customers.view_profile') }}</a>
                                <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('{{ __('ui.admin.customers.confirm_delete') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.common.delete') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('ui.admin.customers.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links() }}
@endsection
