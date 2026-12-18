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

    <form method="GET" class="panel" style="display: grid; grid-template-columns: 3fr 1fr 1fr; gap: 12px; align-items: end;">
        <div class="field">
            <label>{{ __('ui.common.search') }}</label>
            <input type="text" name="search" class="input" value="{{ request('search') }}" placeholder="{{ __('ui.admin.sales.search_placeholder') }}">
        </div>
        <div class="field">
            <label>{{ __('ui.admin.sales.status') }}</label>
            <select name="status" class="input">
                <option value="">{{ __('ui.admin.documents.all') }}</option>
                <option value="completed" @selected(request('status') === 'completed')>{{ __('ui.admin.sales.completed_badge') }}</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>{{ __('ui.admin.sales.cancelled_badge') }}</option>
            </select>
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
                    <th>{{ __('ui.admin.sales.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    @php
                        $document = $sale->primaryDocument();
                        $paid = (float) $sale->payments->sum('amount');
                        $remaining = max(0, (float) $sale->total_amount - $paid);
                        $cancelled = $sale->isCancelled();
                        $statusClass = match ($sale->payment_status) {
                            'paid' => 'badge-green',
                            'partial' => 'badge-blue',
                            default => 'badge-amber',
                        };
                    @endphp
                    <tr>
                        <td>
                            <strong dir="ltr">{{ $sale->invoice_no }}</strong>
                            @if ($document)
                                <div class="text-sm">
                                    <span dir="ltr">{{ $document->number_display }}</span>
                                    <span class="muted">— {{ $document->label() }}</span>
                                </div>
                                @if ($document->allocation_status === \App\Models\Document::ALLOCATION_MISSING)
                                    <span class="badge badge-amber">{{ __('ui.documents.allocation_missing') }}</span>
                                @endif
                            @else
                                <div class="muted text-sm">{{ __('ui.admin.sales.no_document') }}</div>
                            @endif
                            <div class="text-sm">
                                <a href="{{ route('admin.sales.invoice', $sale) }}" target="_blank" rel="noopener">
                                    {{ __('ui.admin.sales.invoice_pdf') }}
                                </a>
                            </div>
                        </td>
                        <td>
                            {{ $sale->car?->title }}
                            <div class="muted text-sm">{{ $sale->car?->stock_no }}</div>
                        </td>
                        <td>
                            @if ($sale->customer)
                                <a href="{{ route('admin.customers.show', $sale->customer) }}">{{ $sale->customer->full_name }}</a>
                                @if ($sale->customer->isBusiness() && $sale->customer->business_name)
                                    <div class="muted text-sm">{{ $sale->customer->business_name }}</div>
                                @endif
                            @else
                                {{ __('ui.common.na') }}
                            @endif
                            <div class="muted text-sm" dir="ltr" style="text-align: start;">{{ $sale->customer?->phone }}</div>
                        </td>
                        <td>{{ $sale->user?->name }}</td>
                        <td>
                            {{ money($sale->total_amount) }}
                            @if (! $cancelled && $remaining > 0.009 && $paid > 0)
                                <div class="muted text-sm">{{ __('ui.admin.sales.remaining_to_pay') }}: {{ money($remaining) }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($sale->payment_method === 'mixed' && $sale->payments->isNotEmpty())
                                @foreach ($sale->payments as $payment)
                                    <div class="text-sm">
                                        {{ __('ui.enums.payment.'.$payment->method) }}
                                        <span class="muted">— {{ money($payment->amount) }}</span>
                                        @if ($payment->receipt)
                                            <span class="muted" dir="ltr">({{ $payment->receipt->number_display }})</span>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                {{ __('ui.enums.payment.'.$sale->payment_method) }}
                            @endif
                        </td>
                        <td>{{ $sale->sale_date?->format('Y-m-d') }}</td>
                        <td>
                            @if ($cancelled)
                                <span class="badge badge-red">{{ __('ui.admin.sales.cancelled_badge') }}</span>
                            @else
                                <span class="badge {{ $statusClass }}">
                                    {{ __('ui.enums.payment_status.'.$sale->payment_status) }}
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($cancelled)
                                <span class="muted text-sm">{{ __('ui.common.na') }}</span>
                            @else
                                <div style="display: flex; flex-direction: column; gap: 6px; min-width: 180px;">
                                    @if ($remaining > 0.009)
                                        <details>
                                            <summary class="btn btn-outline btn-sm" style="cursor: pointer;">{{ __('ui.admin.sales.record_payment') }}</summary>
                                            <form method="POST" action="{{ route('admin.sales.payments.store', $sale) }}" style="margin-top: 8px; display: grid; gap: 6px;">
                                                @csrf
                                                <select name="method" class="input" required aria-label="{{ __('ui.admin.sales.payment_method_label') }}">
                                                    @foreach (['cash', 'bank_transfer', 'check', 'card', 'installment', 'financing'] as $method)
                                                        <option value="{{ $method }}">{{ __('ui.enums.payment.'.$method) }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" inputmode="numeric" name="amount" class="input number-input" value="{{ number_format($remaining, 2, '.', ',') }}" data-money required aria-label="{{ __('ui.admin.sales.amount') }}">
                                                <input type="text" name="reference" class="input" maxlength="80" placeholder="{{ __('ui.admin.sales.reference') }}">
                                                <button type="submit" class="btn btn-gold btn-sm">{{ __('ui.admin.sales.record_payment') }}</button>
                                            </form>
                                        </details>
                                    @endif

                                    @if (! $document && showroom_tax_ready())
                                        <form method="POST" action="{{ route('admin.sales.issue-document', $sale) }}"
                                              onsubmit="return window.confirm(@json(__('ui.admin.sales.issue_document_confirm')))">
                                            @csrf
                                            <button type="submit" class="btn btn-outline btn-sm">{{ __('ui.admin.sales.issue_document') }}</button>
                                        </form>
                                    @endif

                                    <details>
                                        <summary class="btn btn-danger btn-sm" style="cursor: pointer;">{{ __('ui.admin.sales.cancel_sale') }}</summary>
                                        <form method="POST" action="{{ route('admin.sales.cancel', $sale) }}" style="margin-top: 8px; display: grid; gap: 6px;"
                                              onsubmit="return window.confirm(@json(__('ui.admin.sales.confirm_cancel')))">
                                            @csrf
                                            <input type="text" name="reason" class="input" maxlength="255"
                                                   placeholder="{{ __('ui.admin.sales.cancel_reason_placeholder') }}"
                                                   aria-label="{{ __('ui.admin.sales.cancel_reason') }}">
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.admin.sales.cancel_sale') }}</button>
                                        </form>
                                    </details>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="muted">{{ __('ui.admin.sales.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $sales->links() }}

    <script>
        // Format Arabic-Indic digits typed into inline payment amounts.
        document.querySelectorAll('input[data-money]').forEach(input => {
            input.addEventListener('input', () => {
                const digits = input.value
                    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                    .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                    .replace(/[^\d.]/g, '');
                if (!digits) {
                    input.value = '';
                    return;
                }
                const [whole, ...decimals] = digits.split('.');
                const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                input.value = decimals.length ? grouped + '.' + decimals.join('').slice(0, 2) : grouped;
            });
        });
    </script>
@endsection
