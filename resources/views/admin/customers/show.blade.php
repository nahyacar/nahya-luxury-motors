@extends('layouts.admin')

@section('title', __('ui.admin.customers.profile_title').' — '.$customer->full_name)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $customer->full_name }}</h1>
            <p>{{ __('ui.admin.customers.profile_subtitle') }}</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">{{ __('ui.admin.customers.back_to_list') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="#edit-customer" class="btn btn-gold"
                   onclick="document.getElementById('edit-customer').open = true;">{{ __('ui.admin.customers.edit_data') }}</a>
            @endif
        </div>
    </div>

    <div class="panel">
        <h2>{{ __('ui.admin.customers.contact_title') }}</h2>
        <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
            <div>
                <div class="muted text-sm">{{ __('ui.admin.customers.full_name') }}</div>
                <div>{{ $customer->full_name }}</div>
            </div>
            <div>
                <div class="muted text-sm">{{ __('ui.admin.customers.national_id') }}</div>
                <div dir="ltr" style="text-align: start;">{{ $customer->national_id ?: __('ui.common.na') }}</div>
            </div>
            <div>
                <div class="muted text-sm">{{ __('ui.admin.customers.phone') }}</div>
                <div dir="ltr" style="text-align: start;">
                    @if ($customer->phone)
                        <a href="{{ phone_href($customer->phone) }}">{{ $customer->phone }}</a>
                    @else
                        {{ __('ui.common.na') }}
                    @endif
                </div>
            </div>
            <div>
                <div class="muted text-sm">{{ __('ui.admin.customers.email') }}</div>
                <div dir="ltr" style="text-align: start;">
                    @if ($customer->email)
                        <a href="{{ gmail_compose_href($customer->email) }}" target="_blank" rel="noopener">{{ $customer->email }}</a>
                    @else
                        {{ __('ui.common.na') }}
                    @endif
                </div>
            </div>
            <div>
                <div class="muted text-sm">{{ __('ui.admin.customers.city') }}</div>
                <div>{{ $customer->city ?: __('ui.common.na') }}</div>
            </div>
            <div>
                <div class="muted text-sm">{{ __('ui.admin.customers.address') }}</div>
                <div>{{ $customer->address ?: __('ui.common.na') }}</div>
            </div>
        </div>

        @if ($customer->notes)
            <div style="margin-top: 18px;">
                <div class="muted text-sm">{{ __('ui.admin.customers.notes_title') }}</div>
                <div>{{ $customer->notes }}</div>
            </div>
        @endif
    </div>

    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.customers.summary_deals') }}</div>
            <div class="value">{{ $summary['count'] }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.customers.summary_total') }}</div>
            <div class="value">{{ money($summary['total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.customers.summary_paid') }}</div>
            <div class="value">{{ money($summary['paid']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.customers.summary_remaining') }}</div>
            <div class="value">{{ money($summary['remaining']) }}</div>
        </div>
    </div>

    <div class="page-head" style="margin-top: 8px;">
        <div>
            <h2 style="margin: 0;">{{ __('ui.admin.customers.deals_title') }}</h2>
            <p>{{ __('ui.admin.customers.deals_count', ['count' => $summary['count']]) }}</p>
        </div>
        <a href="{{ route('admin.sales.create') }}" class="btn btn-gold">{{ __('ui.admin.customers.record_sale') }}</a>
    </div>

    @forelse ($sales as $sale)
        @php
            $dealPaid = (float) $sale->payments->sum('amount');
            $dealRemaining = max(0, (float) $sale->total_amount - $dealPaid);
            $statusClass = match ($sale->payment_status) {
                'paid' => 'badge-green',
                'partial' => 'badge-blue',
                default => 'badge-amber',
            };
        @endphp

        <div class="panel" style="margin-bottom: 16px;">
            <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; align-items: flex-start;">
                <div>
                    <strong>{{ $sale->invoice_no }}</strong>
                    <div class="text-sm">
                        <a href="{{ route('admin.sales.invoice', $sale) }}" target="_blank" rel="noopener">{{ __('ui.admin.sales.invoice_pdf') }}</a>
                    </div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.date') }}: {{ $sale->sale_date?->format('Y-m-d') }}</div>
                </div>
                <span class="badge {{ $statusClass }}">{{ __('ui.enums.payment_status.'.$sale->payment_status) }}</span>
            </div>

            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); margin-top: 16px;">
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.car') }}</div>
                    <div>
                        {{ $sale->car?->title ?: __('ui.common.na') }}
                        @if ($sale->car?->stock_no)
                            <div class="muted text-sm">{{ $sale->car->stock_no }}</div>
                        @endif
                    </div>
                </div>
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.seller') }}</div>
                    <div>{{ $sale->user?->name ?: __('ui.common.na') }}</div>
                </div>
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.sale_price') }}</div>
                    <div>{{ money($sale->sale_price) }}</div>
                </div>
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.discount') }}</div>
                    <div>{{ money($sale->discount) }}</div>
                </div>
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.total') }}</div>
                    <div><strong>{{ money($sale->total_amount) }}</strong></div>
                </div>
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.paid_total') }}</div>
                    <div>{{ money($dealPaid) }}</div>
                </div>
                <div>
                    <div class="muted text-sm">{{ __('ui.admin.sales.remaining') }}</div>
                    <div>{{ money($dealRemaining) }}</div>
                </div>
            </div>

            <h3 style="margin-top: 20px;">{{ __('ui.admin.customers.deal_payments') }}</h3>

            @if ($sale->payments->isNotEmpty())
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>{{ __('ui.admin.sales.payment_method') }}</th>
                                <th>{{ __('ui.admin.sales.amount') }}</th>
                                <th>{{ __('ui.admin.customers.payment_reference') }}</th>
                                <th>{{ __('ui.admin.customers.payment_date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->payments as $payment)
                                <tr>
                                    <td>{{ __('ui.enums.payment.'.$payment->method) }}</td>
                                    <td>{{ money($payment->amount) }}</td>
                                    <td dir="auto" style="text-align: start;">{{ $payment->reference ?: __('ui.common.na') }}</td>
                                    <td>{{ ($payment->paid_at ?? $sale->sale_date)?->format('Y-m-d') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('ui.admin.customers.no_payments') }}</p>
                <p class="text-sm">
                    {{ __('ui.admin.sales.payment_method') }}:
                    {{ __('ui.enums.payment.'.$sale->payment_method) }}
                </p>
            @endif

            @if ($sale->notes)
                <div style="margin-top: 14px;">
                    <div class="muted text-sm">{{ __('ui.admin.sales.notes') }}</div>
                    <div>{{ $sale->notes }}</div>
                </div>
            @endif
        </div>
    @empty
        <div class="panel">
            <p class="muted">{{ __('ui.admin.customers.no_deals') }}</p>
            <p class="muted text-sm">{{ __('ui.admin.customers.no_deals_hint') }}</p>
        </div>
    @endforelse

    @if (auth()->user()->isAdmin())
        <details class="panel" id="edit-customer" @if ($errors->any()) open @endif>
            <summary style="cursor: pointer; font-weight: 600;">{{ __('ui.admin.customers.edit_title') }}</summary>
            <p class="muted text-sm" style="margin-top: 8px;">{{ __('ui.admin.customers.edit_hint') }}</p>

            <form method="POST" action="{{ route('admin.customers.update', $customer) }}" style="margin-top: 14px;">
                @csrf
                @method('PUT')
                <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
                    <div class="field">
                        <label>{{ __('ui.admin.customers.full_name') }} *</label>
                        <input type="text" name="full_name" class="input" value="{{ old('full_name', $customer->full_name) }}" required>
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.phone') }} *</label>
                        <input type="text" name="phone" class="input" value="{{ old('phone', $customer->phone) }}" required>
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.email') }}</label>
                        <input type="email" name="email" class="input" value="{{ old('email', $customer->email) }}">
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.national_id') }} *</label>
                        <input type="text" name="national_id" class="input" inputmode="numeric" value="{{ old('national_id', $customer->national_id) }}" required>
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.city') }}</label>
                        <input type="text" name="city" class="input" value="{{ old('city', $customer->city) }}">
                    </div>
                    <div class="field">
                        <label>{{ __('ui.admin.customers.address') }}</label>
                        <input type="text" name="address" class="input" value="{{ old('address', $customer->address) }}">
                    </div>
                </div>

                <div class="field">
                    <label>{{ __('ui.admin.customers.notes_title') }}</label>
                    <textarea name="notes" class="input" rows="3">{{ old('notes', $customer->notes) }}</textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-gold">{{ __('ui.admin.customers.save_changes') }}</button>
                    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline">{{ __('ui.common.cancel') }}</a>
                </div>
            </form>
        </details>
    @endif
@endsection
