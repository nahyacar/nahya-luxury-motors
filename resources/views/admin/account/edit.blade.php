@extends('layouts.admin')

@section('title', __('ui.admin.account.title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.account.heading') }}</h1>
            <p>{{ __('ui.admin.account.subtitle') }}</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">{{ __('ui.common.back') }}</a>
    </div>

    <form method="POST" action="{{ route('admin.account.update') }}" class="panel">
        @csrf
        @method('PUT')

        <h2>{{ __('ui.admin.account.profile_heading') }}</h2>

        <div class="form-grid">
            <div class="field">
                <label for="account-name">{{ __('ui.admin.users.name') }} *</label>
                <input type="text" id="account-name" name="name" class="input"
                       value="{{ old('name', $user->name) }}" autocomplete="name" required>
            </div>

            <div class="field">
                <label for="account-email">{{ __('ui.admin.users.email') }} *</label>
                <input type="email" id="account-email" name="email" class="input"
                       value="{{ old('email', $user->email) }}" dir="ltr" autocomplete="email" required>
            </div>

            <div class="field">
                <label for="account-username">{{ __('ui.admin.users.username') }}</label>
                <input type="text" id="account-username" name="username" class="input"
                       value="{{ old('username', $user->username) }}" dir="ltr" autocomplete="username"
                       autocapitalize="none" spellcheck="false">
                <p class="muted text-sm" style="margin-top: 6px;">
                    {{ __('ui.admin.users.username_hint') }}
                </p>
            </div>

            <div class="field">
                <label for="account-phone">{{ __('ui.admin.users.phone') }}</label>
                <input type="text" id="account-phone" name="phone" class="input"
                       value="{{ old('phone', $user->phone) }}" dir="ltr" autocomplete="tel">
            </div>
        </div>

        <hr style="border: 0; border-top: 1px solid var(--line); margin: 26px 0;">

        <h2>{{ __('ui.admin.account.password_heading') }}</h2>
        <p class="muted" style="margin-bottom: 16px;">{{ __('ui.admin.account.password_desc') }}</p>

        <div class="form-grid">
            <div class="field">
                <label for="account-current-password">{{ __('ui.admin.account.current_password') }}</label>
                <input type="password" id="account-current-password" name="current_password" class="input"
                       autocomplete="current-password">
            </div>

            <div class="field">
                <label for="account-new-password">{{ __('ui.admin.account.new_password') }}</label>
                <input type="password" id="account-new-password" name="password" class="input"
                       autocomplete="new-password">
            </div>

            <div class="field">
                <label for="account-confirm-password">{{ __('ui.admin.account.confirm_password') }}</label>
                <input type="password" id="account-confirm-password" name="password_confirmation" class="input"
                       autocomplete="new-password">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-gold">{{ __('ui.common.save') }}</button>
        </div>
    </form>
@endsection
