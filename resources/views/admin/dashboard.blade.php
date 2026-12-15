@extends('layouts.admin')

@section('title', __('ui.admin.dashboard.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.dashboard.heading') }}</h1>
            <p>{{ __('ui.admin.dashboard.subtitle', ['name' => showroom_name()]) }}</p>
        </div>
        <a href="{{ route('admin.cars.create') }}" class="btn btn-gold">{{ __('ui.admin.dashboard.add_car') }}</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.revenue') }}</div>
            <div class="value">{{ money($stats['revenue']) }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.from_sales', ['count' => $stats['sales']]) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.month_revenue') }}</div>
            <div class="value">{{ money($stats['month_revenue']) }}</div>
            <div class="hint">{{ now()->translatedFormat('F Y') }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.inventory_value') }}</div>
            <div class="value">{{ money($stats['inventory_value']) }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.unsold') }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.registered') }}</div>
            <div class="value">{{ $stats['customers'] }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.files') }}</div>
        </div>

        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.total_cars') }}</div>
            <div class="value">{{ $stats['total_cars'] }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.in_system') }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.available') }}</div>
            <div class="value" style="color: var(--green);">{{ $stats['available_cars'] }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.reserved_count', ['count' => $stats['reserved_cars']]) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.sold') }}</div>
            <div class="value" style="color: var(--red);">{{ $stats['sold_cars'] }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.completed') }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.dashboard.leads') }}</div>
            <div class="value" style="color: var(--blue);">{{ $stats['new_inquiries'] }}</div>
            <div class="hint">{{ __('ui.admin.dashboard.followup') }}</div>
        </div>
    </div>

    <div class="panel-grid">
        <div class="panel">
            <div class="flex-between" style="margin-bottom: 14px;">
                <h2 style="margin: 0;">{{ __('ui.admin.dashboard.latest') }}</h2>
                <a href="{{ route('admin.sales.index') }}" class="text-sm" style="color: var(--gold-text);">{{ __('ui.admin.dashboard.view_all') }}</a>
            </div>

            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin.dashboard.invoice') }}</th>
                            <th>{{ __('ui.admin.dashboard.car') }}</th>
                            <th>{{ __('ui.admin.dashboard.customer') }}</th>
                            <th>{{ __('ui.admin.dashboard.amount') }}</th>
                            <th>{{ __('ui.admin.dashboard.date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentSales as $sale)
                            <tr>
                                <td>{{ $sale->invoice_no }}</td>
                                <td>{{ $sale->car_title }}</td>
                                <td>{{ $sale->customer_name }}</td>
                                <td>{{ money($sale->total_amount) }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($sale->sale_date)->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">{{ __('ui.admin.dashboard.no_sales') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <h2>{{ __('ui.admin.dashboard.monthly') }}</h2>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin.dashboard.month') }}</th>
                            <th>{{ __('ui.admin.dashboard.cars_count') }}</th>
                            <th>{{ __('ui.admin.dashboard.revenue_col') }}</th>
                            <th>{{ __('ui.admin.dashboard.avg_sale') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($monthly as $row)
                            <tr>
                                <td>{{ $row->period }}</td>
                                <td>{{ $row->cars_sold }}</td>
                                <td>{{ money($row->revenue) }}</td>
                                <td>{{ money($row->avg_sale) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted">{{ __('ui.admin.dashboard.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>{{ __('ui.admin.dashboard.stock_by_brand') }}</h2>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ __('ui.admin.dashboard.brand') }}</th>
                        <th>{{ __('ui.admin.dashboard.total') }}</th>
                        <th>{{ __('ui.admin.dashboard.available_col') }}</th>
                        <th>{{ __('ui.admin.dashboard.reserved_col') }}</th>
                        <th>{{ __('ui.admin.dashboard.sold_col') }}</th>
                        <th>{{ __('ui.admin.dashboard.stock_value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topBrands as $brand)
                        <tr>
                            <td>{{ $brand->brand }}</td>
                            <td>{{ $brand->total_cars }}</td>
                            <td>{{ $brand->available_cars }}</td>
                            <td>{{ $brand->reserved_cars }}</td>
                            <td>{{ $brand->sold_cars }}</td>
                            <td>{{ money($brand->stock_value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        <div class="panel">
            <div class="flex-between" style="margin-bottom: 14px;">
                <h2 style="margin: 0;">{{ __('ui.admin.settings.working_hours_heading') }}</h2>
                <a href="{{ route('admin.settings.index') }}" class="btn btn-outline btn-sm">{{ __('ui.admin.settings.manage') }}</a>
            </div>
            <div class="hours-list">
                @foreach (working_schedule_lines() as $line)
                    <div class="hours-row">
                        <span>{{ $line['days'] }}</span>
                        <span @if (! $line['closed']) dir="ltr" @endif>{{ $line['hours'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
