@extends('layouts.admin')

@section('title', __('ui.admin.documents.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.documents.heading') }}</h1>
            <p>{{ __('ui.admin.documents.subtitle') }}</p>
        </div>
        <a href="{{ route('admin.documents.export', request()->only(['search', 'type', 'status', 'month', 'from', 'to'])) }}" class="btn btn-outline">
            {{ __('ui.admin.documents.export') }}
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.documents.stat_total') }}</div>
            <div class="value">{{ number_format($stats['count']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.documents.stat_tax_total') }}</div>
            <div class="value">{{ money($stats['tax_total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.documents.stat_vat_total') }}</div>
            <div class="value">{{ money($stats['vat_total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.documents.stat_allocation_missing') }}</div>
            <div class="value">{{ number_format($stats['allocation_missing']) }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.documents.index') }}" class="panel filter-bar">
        <div class="field">
            <label>{{ __('ui.common.search') }}</label>
            <input type="text" name="search" class="input" value="{{ request('search') }}"
                   placeholder="{{ __('ui.admin.sales.search_placeholder') }}">
        </div>

        <div class="field">
            <label>{{ __('ui.admin.documents.type') }}</label>
            <select name="type" class="input">
                <option value="">{{ __('ui.admin.documents.all') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected(request('type') === $type)>
                        {{ __('ui.documents.types.'.$type) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label>{{ __('ui.admin.documents.status') }}</label>
            <select name="status" class="input">
                <option value="">{{ __('ui.admin.documents.all') }}</option>
                <option value="issued" @selected(request('status') === 'issued')>{{ __('ui.admin.documents.status_issued') }}</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>{{ __('ui.admin.documents.status_cancelled') }}</option>
            </select>
        </div>

        <div class="field">
            <label>{{ __('ui.admin.documents.month') }}</label>
            <input type="month" name="month" class="input" value="{{ request('month') }}">
        </div>

        <div class="field">
            <label>{{ __('ui.admin.documents.from') }}</label>
            <input type="date" name="from" class="input" value="{{ request('from') }}">
        </div>

        <div class="field">
            <label>{{ __('ui.admin.documents.to') }}</label>
            <input type="date" name="to" class="input" value="{{ request('to') }}">
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-gold">{{ __('ui.common.filter') }}</button>
            <a href="{{ route('admin.documents.index') }}" class="btn btn-outline">{{ __('ui.common.reset') }}</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('ui.admin.documents.number') }}</th>
                    <th>{{ __('ui.admin.documents.type') }}</th>
                    <th>{{ __('ui.admin.documents.date') }}</th>
                    <th>{{ __('ui.admin.documents.customer') }}</th>
                    <th>{{ __('ui.admin.documents.sale') }}</th>
                    <th>{{ __('ui.admin.documents.total') }}</th>
                    <th>{{ __('ui.admin.documents.vat') }}</th>
                    <th>{{ __('ui.admin.documents.track') }}</th>
                    <th>{{ __('ui.admin.documents.allocation') }}</th>
                    <th>{{ __('ui.admin.documents.status') }}</th>
                    <th>{{ __('ui.admin.sales.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($documents as $document)
                    @php
                        $customer = $document->customer_snapshot ?? [];
                        $isBusiness = ($customer['entity_type'] ?? 'private') === 'business';
                        $customerName = $isBusiness
                            ? (($customer['business_name'] ?? '') ?: ($customer['full_name'] ?? '—'))
                            : (($customer['full_name'] ?? '') ?: '—');
                    @endphp
                    <tr>
                        <td>
                            <strong dir="ltr">{{ $document->number_display }}</strong>
                            @if ($document->isCreditNote() && $document->parent)
                                <div class="muted text-sm">
                                    {{ $document->parent->number_display }}
                                </div>
                            @endif
                        </td>
                        <td>
                            {{ $document->label() }}
                            @if ($document->isCreditNote() && $document->parent)
                                <div class="muted text-sm">{{ $document->parent->label() }}</div>
                            @endif
                        </td>
                        <td dir="ltr">{{ $document->issued_at?->format('Y-m-d H:i') }}</td>
                        <td>{{ $customerName }}</td>
                        <td>
                            @if ($document->sale)
                                <span dir="ltr">{{ $document->sale->invoice_no }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ money($document->gross_total) }}</td>
                        <td>{{ money($document->vat_amount) }}</td>
                        <td>{{ $document->trackLabel() }}</td>
                        <td>
                            @if ($document->allocation_status === \App\Models\Document::ALLOCATION_PROVIDED)
                                <span dir="ltr">{{ $document->allocation_number }}</span>
                            @elseif ($document->allocation_status === \App\Models\Document::ALLOCATION_MISSING)
                                <span class="badge badge-red">{{ __('ui.admin.documents.allocation_missing_badge') }}</span>
                            @else
                                <span class="muted text-sm">{{ __('ui.documents.allocation_not_required') }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($document->isCancelled())
                                <span class="badge badge-red">{{ __('ui.admin.documents.status_cancelled') }}</span>
                            @else
                                <span class="badge badge-green">{{ __('ui.admin.documents.status_issued') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="text-sm" style="display: flex; flex-direction: column; gap: 4px;">
                                <a href="{{ route('admin.documents.pdf', $document) }}" target="_blank" rel="noopener">
                                    {{ __('ui.admin.documents.pdf') }}
                                </a>
                                <a href="{{ route('admin.documents.pdf', [$document, 'copy' => 1]) }}" target="_blank" rel="noopener">
                                    {{ __('ui.admin.documents.copy') }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="muted">{{ __('ui.admin.documents.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $documents->links() }}
@endsection
