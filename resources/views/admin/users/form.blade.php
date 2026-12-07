@extends('layouts.admin')

@section('title', $user->exists ? __('ui.admin.users.edit_title') : __('ui.admin.users.create_title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $user->exists ? __('ui.admin.users.edit_heading') : __('ui.admin.users.create_heading') }}</h1>
            <p>{{ $user->exists ? $user->email : __('ui.admin.users.create_subtitle') }}</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline">{{ __('ui.common.back') }}</a>
    </div>

    <form method="POST"
          action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
          class="panel">
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="user-name">{{ __('ui.admin.users.name') }} *</label>
                <input type="text" id="user-name" name="name" class="input"
                       value="{{ old('name', $user->name) }}" autocomplete="name" required>
            </div>

            <div class="field">
                <label for="user-email">{{ __('ui.admin.users.email') }} *</label>
                <input type="email" id="user-email" name="email" class="input"
                       value="{{ old('email', $user->email) }}" dir="ltr" autocomplete="email" required>
            </div>

            <div class="field">
                <label for="user-username">{{ __('ui.admin.users.username') }}</label>
                <input type="text" id="user-username" name="username" class="input"
                       value="{{ old('username', $user->username) }}" dir="ltr" autocomplete="username"
                       autocapitalize="none" spellcheck="false">
                <p class="muted text-sm" style="margin-top: 6px;">
                    {{ __('ui.admin.users.username_hint') }}
                </p>
            </div>

            <div class="field">
                <label for="user-phone">{{ __('ui.admin.users.phone') }}</label>
                <input type="text" id="user-phone" name="phone" class="input"
                       value="{{ old('phone', $user->phone) }}" dir="ltr" autocomplete="tel">
            </div>

            <div class="field">
                <label for="user-role">{{ __('ui.admin.users.role') }} *</label>
                <select id="user-role" name="role" class="input" required>
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>
                        {{ __('ui.admin.users.role_admin') }}
                    </option>
                    <option value="staff" @selected(old('role', $user->role) === 'staff')>
                        {{ __('ui.admin.users.role_staff') }}
                    </option>
                </select>
                <p class="muted text-sm" style="margin-top: 6px;">
                    {{ __('ui.admin.users.role_hint') }}
                </p>
            </div>

            <div class="field">
                <label for="user-password">
                    {{ __('ui.admin.users.password') }} {{ $user->exists ? __('ui.common.optional') : '*' }}
                </label>
                <input type="password" id="user-password" name="password" class="input"
                       autocomplete="new-password" @required(! $user->exists)>
                <p class="muted text-sm" style="margin-top: 6px;">
                    {{ $user->exists ? __('ui.admin.users.password_hint') : __('ui.admin.users.password_create_hint') }}
                </p>
            </div>

            <div class="field">
                <label for="user-password-confirmation">{{ __('ui.admin.users.password_confirmation') }}</label>
                <input type="password" id="user-password-confirmation" name="password_confirmation" class="input"
                       autocomplete="new-password" @required(! $user->exists)>
            </div>
        </div>

        <div class="field" style="margin-top: 4px;">
            <input type="hidden" name="is_active" value="0">
            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $user->is_active ? '1' : '0') === '1')>
                {{ __('ui.admin.users.active_hint') }}
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-gold">
                {{ $user->exists ? __('ui.admin.users.save') : __('ui.admin.users.create') }}
            </button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline">{{ __('ui.common.cancel') }}</a>
        </div>
    </form>
@endsection
