@extends('layouts.admin')

@section('title', __('ui.admin.cars.title'))

@php
    $statusClasses = ['available' => 'badge-green', 'reserved' => 'badge-amber', 'sold' => 'badge-red'];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.cars.heading') }}</h1>
            <p>{{ __('ui.admin.cars.count', ['count' => $cars->total()]) }}</p>
        </div>
        <a href="{{ route('admin.cars.create') }}" class="btn btn-gold">{{ __('ui.admin.cars.add') }}</a>
    </div>

    <form method="GET" class="panel" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 12px; align-items: end;">
        <div class="field">
            <label>{{ __('ui.admin.cars.search') }}</label>
            <input type="text" name="search" class="input" value="{{ request('search') }}" placeholder="{{ __('ui.admin.cars.search_placeholder') }}">
        </div>
        <div class="field">
            <label>{{ __('ui.admin.cars.status') }}</label>
            <select name="status" class="input">
                <option value="">{{ __('ui.admin.cars.all') }}</option>
                @foreach (['available', 'reserved', 'sold'] as $value)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ __('ui.enums.status.'.$value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>{{ __('ui.admin.cars.brand') }}</label>
            <select name="brand_id" class="input">
                <option value="">{{ __('ui.admin.cars.all') }}</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->display_name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-outline">{{ __('ui.admin.cars.filter') }}</button>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('ui.admin.cars.image') }}</th>
                    <th>{{ __('ui.admin.cars.car') }}</th>
                    <th>{{ __('ui.admin.cars.brand') }}</th>
                    <th>{{ __('ui.admin.cars.model') }}</th>
                    <th>{{ __('ui.admin.cars.price') }}</th>
                    <th>{{ __('ui.admin.cars.mileage') }}</th>
                    <th>{{ __('ui.admin.cars.status') }}</th>
                    <th>{{ __('ui.admin.cars.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cars as $car)
                    <tr>
                        <td>
                            @if ($car->primaryImage)
                                <img src="{{ $car->primaryImage->url }}" alt="" style="width: 72px; height: 46px; object-fit: cover; border-radius: var(--radius-xs); corner-shape: squircle;">
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $car->title }}</strong>
                            <div class="muted text-sm">{{ $car->stock_no }}</div>
                        </td>
                        <td>{{ $car->brand->display_name }}</td>
                        <td>{{ $car->year }}</td>
                        <td>{{ money($car->price) }}</td>
                        <td>{{ number_format($car->mileage) }} {{ __('ui.common.km') }}</td>
                        <td>
                            <span class="badge {{ $statusClasses[$car->status] ?? 'badge-muted' }}">{{ __('ui.enums.status.'.$car->status) }}</span>
                            @if ($car->is_featured)
                                <span class="badge badge-gold">{{ __('ui.admin.cars.featured') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('cars.show', $car) }}" target="_blank" class="btn btn-ghost btn-sm">{{ __('ui.admin.cars.view') }}</a>
                                <a href="{{ route('admin.cars.edit', $car) }}" class="btn btn-outline btn-sm">{{ __('ui.admin.cars.edit') }}</a>
                                <form method="POST" action="{{ route('admin.cars.destroy', $car) }}" onsubmit="return confirm('{{ __('ui.admin.cars.confirm_delete') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.admin.cars.delete') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">{{ __('ui.admin.cars.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $cars->links() }}
@endsection
