@extends('layouts.admin')

@section('title', __('ui.admin.bookings.title'))

@php
    $inquiryClasses = ['new' => 'badge-amber', 'read' => 'badge-blue', 'replied' => 'badge-green'];
    $inquiryStatus = collect(['new', 'read', 'replied'])->mapWithKeys(fn ($s) => [$s => __('ui.enums.inquiry.'.$s)]);
@endphp

@section('content')
    <form method="POST" action="{{ route('admin.bookings.inquiries.update') }}" id="inquiries-form">
        @csrf
        @method('PATCH')

        <div class="page-head">
            <div>
                <h1>{{ __('ui.admin.bookings.heading') }}</h1>
                <p>{{ __('ui.admin.bookings.subtitle') }}</p>
            </div>
            <div class="bulk-actions">
                <span class="bulk-hint" id="inquiries-dirty-hint" hidden>{{ __('ui.admin.bookings.unsaved_changes') }}</span>
                <button type="submit" class="btn btn-gold">{{ __('ui.admin.bookings.save_all') }}</button>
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
                        <th>{{ __('ui.admin.bookings.contact_time') }}</th>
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
                            <td>{{ $inquiry->preferred_contact_time ? __('ui.enums.contact_time.'.$inquiry->preferred_contact_time) : '—' }}</td>
                            <td>
                                <span class="badge {{ $inquiryClasses[$inquiry->status] ?? 'badge-muted' }}">{{ $inquiryStatus[$inquiry->status] ?? $inquiry->status }}</span>
                            </td>
                            <td>
                                <select name="statuses[{{ $inquiry->id }}]"
                                        data-initial="{{ $inquiry->status }}"
                                        class="input inquiry-status"
                                        style="width: 130px; padding: 6px 10px;"
                                        aria-label="{{ __('ui.admin.bookings.status') }} — {{ $inquiry->name }}">
                                    @foreach ($inquiryStatus as $value => $label)
                                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">{{ __('ui.admin.bookings.empty_inquiries') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $inquiries->links() }}
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('inquiries-form');
            if (!form) return;

            const hint = document.getElementById('inquiries-dirty-hint');
            const dirty = new Set();

            form.addEventListener('change', (event) => {
                const select = event.target.closest('.inquiry-status');
                if (!select) return;

                const row = select.closest('tr');

                if (select.value !== select.dataset.initial) {
                    dirty.add(select);
                    row?.classList.add('is-dirty');
                } else {
                    dirty.delete(select);
                    row?.classList.remove('is-dirty');
                }

                if (hint) hint.hidden = dirty.size === 0;
            });
        })();
    </script>
@endpush
