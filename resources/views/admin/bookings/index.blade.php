@extends('layouts.admin')

@section('title', __('ui.admin.bookings.title'))

@php
    $inquiryClasses = ['new' => 'badge-amber', 'read' => 'badge-blue', 'replied' => 'badge-green'];
    $inquiryStatus = collect(['new', 'read', 'replied'])->mapWithKeys(fn ($s) => [$s => __('ui.enums.inquiry.'.$s)]);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.bookings.heading') }}</h1>
            <p>{{ __('ui.admin.bookings.subtitle') }}</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('ui.admin.bookings.customer') }}</th>
                    <th>{{ __('ui.admin.bookings.car') }}</th>
                    <th>{{ __('ui.car.message') }}</th>
                    <th>{{ __('ui.admin.bookings.phone') }}</th>
                    <th>{{ __('ui.admin.bookings.status') }}</th>
                    <th>{{ __('ui.admin.bookings.update') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inquiries as $inquiry)
                    <tr>
                        <td>{{ $inquiry->name }}</td>
                        <td>{{ $inquiry->car?->title ?? __('ui.admin.bookings.general') }}</td>
                        <td style="max-width: 320px;">{{ $inquiry->message }}</td>
                        <td dir="ltr" style="text-align: start;">{{ $inquiry->phone }}</td>
                        <td>
                            <span class="badge {{ $inquiryClasses[$inquiry->status] ?? 'badge-muted' }}">{{ $inquiryStatus[$inquiry->status] ?? $inquiry->status }}</span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.bookings.inquiries.update', $inquiry) }}" style="display: flex; gap: 6px;">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="input" style="width: 120px; padding: 6px 10px;">
                                    @foreach ($inquiryStatus as $value => $label)
                                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">{{ __('ui.admin.bookings.save') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('ui.admin.bookings.empty_inquiries') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $inquiries->links() }}
@endsection
