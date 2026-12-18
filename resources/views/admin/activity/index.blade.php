@extends('layouts.admin')

@section('title', __('ui.admin.activity.title'))

@php
    $sensitive = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token'];
    $formatValue = function ($value, ?string $key = null) {
        if (is_bool($value) || ($key === 'is_active' && ($value === 0 || $value === 1 || $value === '0' || $value === '1'))) {
            return (bool) $value ? __('ui.common.yes') : __('ui.common.no');
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '—';
        }

        if ($value === null || $value === '') {
            return '—';
        }

        if (is_numeric($value)) {
            return (float) $value === (float) (int) $value
                ? number_format((float) $value, 0, '.', ',')
                : number_format((float) $value, 2, '.', ',');
        }

        return (string) $value;
    };
    $label = function (string $key) {
        $field = str_contains($key, '.') ? substr($key, strrpos($key, '.') + 1) : $key;

        return __('ui.activity.fields.'.$field) !== 'ui.activity.fields.'.$field
            ? __('ui.activity.fields.'.$field)
            : ucfirst(str_replace('_', ' ', $field));
    };
    $describe = function ($log) {
        if (! $log->description) {
            return null;
        }

        if (str_starts_with($log->description, '{')) {
            $decoded = json_decode($log->description, true);

            if (is_array($decoded) && isset($decoded['key'])) {
                return __($decoded['key'], $decoded['params'] ?? []);
            }
        }

        return $log->description;
    };
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.activity.heading') }}</h1>
            <p>{{ __('ui.admin.activity.subtitle') }}</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.activity.total') }}</div>
            <div class="value">{{ number_format($summary['total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.activity.today') }}</div>
            <div class="value">{{ number_format($summary['today']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.activity.users') }}</div>
            <div class="value">{{ number_format($summary['users']) }}</div>
        </div>
        <div class="stat-card">
            <div class="label">{{ __('ui.admin.activity.sales') }}</div>
            <div class="value">{{ number_format($summary['sales']) }}</div>
        </div>
    </div>

    <form method="GET" class="panel filter-bar">
        <div class="field">
            <label>{{ __('ui.admin.activity.action') }}</label>
            <select name="action" class="input">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ __('ui.activity.actions.'.strtolower($action)) !== 'ui.activity.actions.'.strtolower($action) ? __('ui.activity.actions.'.strtolower($action)) : $action }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>{{ __('ui.admin.activity.table') }}</label>
            <select name="table" class="input">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach ($tables as $table)
                    <option value="{{ $table }}" @selected(request('table') === $table)>{{ $label($table) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>{{ __('ui.admin.activity.user') }}</label>
            <select name="user" class="input">
                <option value="">{{ __('ui.common.all') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((int) request('user') === $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>{{ __('ui.admin.activity.from') }}</label>
            <input type="date" name="from" class="input" value="{{ request('from') }}">
        </div>
        <div class="field">
            <label>{{ __('ui.admin.activity.to') }}</label>
            <input type="date" name="to" class="input" value="{{ request('to') }}">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-gold">{{ __('ui.common.apply') }}</button>
            <a href="{{ route('admin.activity.index') }}" class="btn btn-outline">{{ __('ui.common.reset') }}</a>
        </div>
    </form>

    <div class="activity-list">
        @forelse ($logs as $log)
            @php
                $old = collect(\Illuminate\Support\Arr::dot($log->old_values ?? []))->except($sensitive);
                $new = collect(\Illuminate\Support\Arr::dot($log->new_values ?? []))->except($sensitive);
                $keys = $old->keys()->merge($new->keys())->unique();
                $actorName = $log->user_name ?: $log->user?->name;
                $actorLabel = $actorName ?: (strtoupper($log->action) === 'INQUIRY' ? __('ui.activity.visitor') : __('ui.activity.system'));
                $actorInitial = $actorName ? mb_strtoupper(mb_substr($actorName, 0, 1)) : '•';
            @endphp

            <article class="activity-item">
                <div class="activity-head">
                    <div class="activity-title">
                        <span class="badge {{ match (strtoupper($log->action)) {
                            'CREATE', 'SALE' => 'badge-green',
                            'UPDATE' => 'badge-blue',
                            'DELETE', 'CANCEL' => 'badge-red',
                            'LOGIN', 'LOGOUT' => 'badge-amber',
                            default => 'badge-muted',
                        } }}">
                            {{ __('ui.activity.actions.'.strtolower($log->action)) !== 'ui.activity.actions.'.strtolower($log->action) ? __('ui.activity.actions.'.strtolower($log->action)) : $log->action }}
                        </span>
                        <strong>{{ $describe($log) ?: $label($log->table_name).' #'.$log->record_id }}</strong>
                    </div>
                    <div class="activity-meta">
                        <span class="activity-user" title="{{ __('ui.admin.activity.performed_by') }}">
                            <span class="activity-avatar" aria-hidden="true">{{ $actorInitial }}</span>
                            <span>{{ $actorLabel }}</span>
                        </span>
                        <span>{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                        @if ($log->ip_address)
                            <span dir="ltr">{{ $log->ip_address }}</span>
                        @endif
                    </div>
                </div>

                @if ($keys->isNotEmpty())
                    <div class="activity-changes">
                        @foreach ($keys as $key)
                            <div class="activity-change">
                                <span class="activity-key">{{ $label($key) }}</span>
                                <span class="activity-old">{{ $formatValue($old->get($key), $key) }}</span>
                                <span class="activity-arrow" dir="ltr">{{ locale_dir() === 'rtl' ? '←' : '→' }}</span>
                                <span class="activity-new">{{ $formatValue($new->get($key), $key) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <div class="panel muted">{{ __('ui.admin.activity.empty') }}</div>
        @endforelse
    </div>

    {{ $logs->links() }}
@endsection
