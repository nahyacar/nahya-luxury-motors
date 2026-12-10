@extends('layouts.admin')

@section('title', __('ui.admin.sales.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.sales.heading') }}</h1>
            <p>{{ __('ui.admin.sales.count', ['count' => $sales->total()]) }}</p>
        </div>
        <a href="{{ route('admin.sales.create') }}" class="btn btn-gold">{{ __('ui.admin.sales.add') }}</a>
    </div>

    @if (session('sale_customer_id'))
        <p class="muted" style="margin-top: -8px;">
            <a href="{{ route('admin.customers.show', session('sale_customer_id')) }}" style="color: var(--gold);">{{ __('ui.admin.customers.view_profile') }}</a>
        </p>
    @endif

    <form method="GET" class="panel" style="display: grid; grid-template-columns: 3fr 1fr; gap: 12px; align-items: end;">
        <div class="field">
            <label>{{ __('ui.common.search') }}</label>
            <input type="text" name="search" class="input" value="{{ request('search') }}" placeholder="{{ __('ui.admin.sales.search_placeholder') }}">
        </div>
        <button type="submit" class="btn btn-outline">{{ __('ui.common.search') }}</button>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('ui.admin.sales.invoice') }}</th>
                    <th>{{ __('ui.admin.sales.car') }}</th>
                    <th>{{ __('ui.admin.sales.customer') }}</th>
                    <th>{{ __('ui.admin.sales.seller') }}</th>
                    <th>{{ __('ui.admin.sales.total') }}</th>
                    <th>{{ __('ui.admin.sales.payment_method') }}</th>
                    <th>{{ __('ui.admin.sales.date') }}</th>
                    <th>{{ __('ui.admin.sales.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td>
                            <strong>{{ $sale->invoice_no }}</strong>
                            <div class="text-sm">
                                <a href="{{ route('admin.sales.invoice', $sale) }}" target="_blank" rel="noopener">{{ __('ui.admin.sales.invoice_pdf') }}</a>
                            </div>
                            <form method="POST" action="{{ route('admin.sales.thank-you', $sale) }}" style="margin-top: 4px;">
                                @csrf
                                <button type="submit" class="text-sm" style="background: none; border: 0; padding: 0; color: var(--gold); cursor: pointer; font: inherit;">
                                    {{ __('ui.admin.sales.resend_thank_you') }}
                                </button>
                            </form>
                        </td>
                        <td>
                            {{ $sale->car?->title }}
                            <div class="muted text-sm">{{ $sale->car?->stock_no }}</div>
                        </td>
                        <td>
                            @if ($sale->customer)
                                <a href="{{ route('admin.customers.show', $sale->customer) }}">{{ $sale->customer->full_name }}</a>
                            @else
                                {{ __('ui.common.na') }}
                            @endif
                            <div class="muted text-sm" dir="ltr" style="text-align: start;">{{ $sale->customer?->phone }}</div>
                        </td>
                        <td>{{ $sale->user?->name }}</td>
                        <td>{{ money($sale->total_amount) }}</td>
                        <td>
                            @if ($sale->payment_method === 'mixed' && $sale->payments->isNotEmpty())
                                @foreach ($sale->payments as $payment)
                                    <div class="text-sm">
                                        {{ __('ui.enums.payment.'.$payment->method) }}
                                        <span class="muted">— {{ money($payment->amount) }}</span>
                                    </div>
                                @endforeach
                            @else
                                {{ __('ui.enums.payment.'.$sale->payment_method) }}
                            @endif
                        </td>
                        <td>{{ $sale->sale_date?->format('Y-m-d') }}</td>
                        <td>
                            @php
                                $statusClass = match ($sale->payment_status) {
                                    'paid' => 'badge-green',
                                    'partial' => 'badge-blue',
                                    default => 'badge-amber',
                                };
                            @endphp
                            <span class="badge {{ $statusClass }}">
                                {{ __('ui.enums.payment_status.'.$sale->payment_status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">{{ __('ui.admin.sales.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $sales->links() }}
@endsection
