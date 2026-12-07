@extends('layouts.admin')

@section('title', __('ui.admin.reports.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.reports.heading') }}</h1>
            <p>{{ __('ui.admin.reports.subtitle') }}</p>
        </div>
    </div>

    <div class="panel">
        <div class="flex-between" style="margin-bottom: 16px;">
            <h2 style="margin: 0;">{{ __('ui.admin.reports.monthly_proc') }}</h2>
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
            <div class="field">
                <label>{{ __('ui.admin.reports.year') }}</label>
                <input type="number" name="year" class="input" value="{{ $year }}" min="2000" max="2100">
            </div>
            <div class="field">
                <label>{{ __('ui.admin.reports.month') }}</label>
                <select name="month" class="input">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($month === $m)>{{ $m }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="btn btn-gold">{{ __('ui.admin.reports.run') }}</button>
        </form>

        <div class="stats-grid" style="margin-top: 20px; margin-bottom: 0;">
            <div class="stat-card">
                <div class="label">{{ __('ui.admin.reports.cars_sold') }}</div>
                <div class="value">{{ $procedureResult->cars_sold ?? 0 }}</div>
            </div>
            <div class="stat-card">
                <div class="label">{{ __('ui.admin.reports.revenue') }}</div>
                <div class="value">{{ money($procedureResult->revenue ?? 0) }}</div>
            </div>
            <div class="stat-card">
                <div class="label">{{ __('ui.admin.reports.avg_sale') }}</div>
                <div class="value">{{ money($procedureResult->avg_sale ?? 0) }}</div>
            </div>
            <div class="stat-card">
                <div class="label">{{ __('ui.admin.reports.top_sale') }}</div>
                <div class="value">{{ money($procedureResult->top_sale ?? 0) }}</div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>{{ __('ui.admin.reports.inventory_view') }}</h2>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ __('ui.admin.reports.brand') }}</th>
                        <th>{{ __('ui.admin.reports.total') }}</th>
                        <th>{{ __('ui.admin.reports.available') }}</th>
                        <th>{{ __('ui.admin.reports.reserved') }}</th>
                        <th>{{ __('ui.admin.reports.sold') }}</th>
                        <th>{{ __('ui.admin.reports.stock_value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($inventory as $row)
                        <tr>
                            <td>{{ $row->brand }}</td>
                            <td>{{ $row->total_cars }}</td>
                            <td>{{ $row->available_cars }}</td>
                            <td>{{ $row->reserved_cars }}</td>
                            <td>{{ $row->sold_cars }}</td>
                            <td>{{ money($row->stock_value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-grid">
        <div class="panel">
            <h2>{{ __('ui.admin.reports.monthly_view') }}</h2>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin.reports.month') }}</th>
                            <th>{{ __('ui.admin.reports.cars_count') }}</th>
                            <th>{{ __('ui.admin.reports.revenue_col') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($monthly as $row)
                            <tr>
                                <td>{{ $row->period }}</td>
                                <td>{{ $row->cars_sold }}</td>
                                <td>{{ money($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">{{ __('ui.admin.reports.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <h2>{{ __('ui.admin.reports.top_customers') }}</h2>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin.reports.customer') }}</th>
                            <th>{{ __('ui.admin.reports.purchases') }}</th>
                            <th>{{ __('ui.admin.reports.total_spent') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topCustomers as $row)
                            <tr>
                                <td>{{ $row->full_name }}</td>
                                <td>{{ $row->purchases }}</td>
                                <td>{{ money($row->total_spent) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">{{ __('ui.admin.reports.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>{{ __('ui.admin.reports.audit') }}</h2>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('ui.admin.reports.action') }}</th>
                        <th>{{ __('ui.admin.activity.user') }}</th>
                        <th>{{ __('ui.admin.reports.table') }}</th>
                        <th>{{ __('ui.admin.reports.record') }}</th>
                        <th>{{ __('ui.admin.reports.new_values') }}</th>
                        <th>{{ __('ui.admin.reports.date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td>{{ $log->id }}</td>
                            <td><span class="badge badge-gold">{{ $log->action }}</span></td>
                            <td>{{ $log->user_name ?: ($log->user?->name ?? __('ui.activity.system')) }}</td>
                            <td>{{ $log->table_name }}</td>
                            <td>{{ $log->record_id }}</td>
                            <td class="text-sm" style="max-width: 380px;">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</td>
                            <td>{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">{{ __('ui.admin.reports.empty_audit') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
