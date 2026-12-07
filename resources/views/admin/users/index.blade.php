@extends('layouts.admin')

@section('title', __('ui.admin.users.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.users.heading') }}</h1>
            <p>{{ __('ui.admin.users.count', ['count' => $users->total()]) }}</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-gold">{{ __('ui.admin.users.add') }}</a>
    </div>

    <div class="stats-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.users.admins_count') }}</div>
            <div class="value">{{ $totalAdmins }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.users.staff_count') }}</div>
            <div class="value">{{ $totalStaff }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.users.active_count') }}</div>
            <div class="value">{{ $activeAccounts }}</div>
        </div>
    </div>

    <form method="GET" class="panel" style="display: grid; grid-template-columns: 3fr 1fr; gap: 12px; align-items: end;">
        <div class="field">
            <label>{{ __('ui.common.search') }}</label>
            <input type="text" name="search" class="input" value="{{ $search }}" placeholder="{{ __('ui.admin.users.search_placeholder') }}">
        </div>
        <button type="submit" class="btn btn-outline">{{ __('ui.common.search') }}</button>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('ui.admin.users.name') }}</th>
                    <th>{{ __('ui.admin.users.role') }}</th>
                    <th>{{ __('ui.admin.users.phone') }}</th>
                    <th>{{ __('ui.admin.users.status') }}</th>
                    <th>{{ __('ui.admin.users.last_login') }}</th>
                    <th>{{ __('ui.admin.users.created_at') }}</th>
                    <th>{{ __('ui.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <strong>{{ $user->name }}</strong>
                            @if ($user->is(auth()->user()))
                                <span class="badge badge-gold">{{ __('ui.admin.users.you') }}</span>
                            @endif
                            @if ($user->username)
                                <div class="muted text-sm" dir="ltr" style="text-align: start;">&#64;{{ $user->username }}</div>
                            @endif
                            <div class="muted text-sm" dir="ltr" style="text-align: start;">{{ $user->email }}</div>
                        </td>
                        <td style="white-space: nowrap;">
                            @if ($user->role === 'admin')
                                <span class="badge badge-gold">{{ __('ui.admin.users.role_admin_short') }}</span>
                            @else
                                <span class="badge badge-blue">{{ __('ui.admin.users.role_staff_short') }}</span>
                            @endif
                        </td>
                        <td dir="ltr" style="text-align: start; white-space: nowrap;">{{ $user->phone ?: __('ui.common.na') }}</td>
                        <td>
                            @if ($user->is_active)
                                <span class="badge badge-green">{{ __('ui.admin.users.active') }}</span>
                            @else
                                <span class="badge badge-muted">{{ __('ui.admin.users.inactive') }}</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;">{{ $user->last_login_at?->format('Y-m-d H:i') ?? __('ui.admin.users.never') }}</td>
                        <td style="white-space: nowrap;">{{ $user->created_at?->format('Y-m-d') }}</td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline btn-sm">{{ __('ui.common.edit') }}</a>

                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            {{ $user->is_active ? __('ui.admin.users.deactivate') : __('ui.admin.users.activate') }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                          onsubmit="return confirm('{{ __('ui.admin.users.confirm_delete') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">{{ __('ui.common.delete') }}</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('ui.admin.users.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
@endsection
