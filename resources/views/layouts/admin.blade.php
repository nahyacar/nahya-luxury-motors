<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ locale_dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.admin.panel')) — {{ showroom_name() }}</title>
    <link rel="icon" type="image/png" href="{{ brand_asset_url('favicon') }}">
    <link rel="apple-touch-icon" href="{{ brand_asset_url('mark') }}">
    <meta name="theme-color" content="{{ showroom_primary_color() }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @include('partials.theme-colors')
    @include('partials.theme-init')
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
            <img src="{{ brand_asset_url('light') }}" alt="{{ showroom_name() }}" class="brand-lockup">
            <span class="sidebar-brand-sub">{{ __('ui.admin.panel') }}</span>
        </a>

        <div class="sidebar-tools">
            <div class="lang-switch" style="flex-wrap: wrap;" aria-label="{{ __('ui.common.language') }}">
                @foreach (config('app.locales') as $code => $meta)
                    <a href="{{ route('language.switch', $code) }}"
                       class="{{ app()->getLocale() === $code ? 'active' : '' }}"
                       lang="{{ $code }}" hreflang="{{ $code }}">{{ $meta['name'] }}</a>
                @endforeach
            </div>

            @include('partials.theme-toggle')
        </div>

        <nav class="side-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">📊 {{ __('ui.admin.dashboard.heading') }}</a>
            <a href="{{ route('admin.cars.index') }}" class="{{ request()->routeIs('admin.cars.*') ? 'active' : '' }}">🚗 {{ __('ui.admin.cars.heading') }}</a>
            <a href="{{ route('admin.sales.index') }}" class="{{ request()->routeIs('admin.sales.*') ? 'active' : '' }}">🧾 {{ __('ui.admin.sales.heading') }}</a>
            <a href="{{ route('admin.documents.index') }}" class="{{ request()->routeIs('admin.documents.*') ? 'active' : '' }}">📄 {{ __('ui.admin.documents.heading') }}</a>
            <a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">👥 {{ __('ui.admin.customers.heading') }}</a>
            <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                <span>📅 {{ __('ui.admin.bookings.heading') }}</span>
                @php($pendingInquiries = (int) ($unansweredInquiries ?? 0))
                @if ($pendingInquiries > 0)
                    <span class="nav-badge" title="{{ __('ui.admin.bookings.unanswered_badge', ['count' => $pendingInquiries]) }}" aria-label="{{ __('ui.admin.bookings.unanswered_badge', ['count' => $pendingInquiries]) }}">{{ $pendingInquiries > 99 ? '99+' : $pendingInquiries }}</span>
                @endif
            </a>
            <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">📈 {{ __('ui.admin.reports.heading') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.activity.index') }}" class="{{ request()->routeIs('admin.activity.*') ? 'active' : '' }}">🕘 {{ __('ui.admin.activity.heading') }}</a>
                <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">⚙️ {{ __('ui.admin.settings.heading') }}</a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">👤 {{ __('ui.admin.users.heading') }}</a>
            @endif
            <div class="sep"></div>
            <a href="{{ route('home') }}" target="_blank">🌐 {{ __('ui.admin.view_site') }}</a>
        </nav>

        <div class="sidebar-user">
            <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
            <div dir="ltr">{{ auth()->user()->email }}</div>
            <a href="{{ route('admin.account.edit') }}" class="btn btn-outline btn-sm btn-block" style="margin-top: 12px;">{{ __('ui.admin.account.heading') }}</a>
            <form method="POST" action="{{ route('logout') }}" style="margin-top: 8px;">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm btn-block">{{ __('ui.admin.logout') }}</button>
            </form>
        </div>
    </aside>

    <main class="main">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>{{ __('ui.admin.errors_title') }}</strong>
                <ul style="margin-top: 6px; list-style: disc; padding-inline-start: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
@include('partials.theme-script')
@stack('scripts')
</body>
</html>
