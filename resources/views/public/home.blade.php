@extends('layouts.public')

@section('title', __('ui.home.meta', ['name' => showroom_name(), 'city' => showroom_city_name()]))
@section('body_class', 'home-page')

@section('content')
    <section class="hero">
        <div class="container">
            <div class="hero-copy">
                <span class="eyebrow">{{ showroom_name() }}</span>
                <h1>{{ __('ui.home.hero_title_1') }} <em>{{ __('ui.home.hero_title_2') }}</em></h1>
                <p>{{ __('ui.home.hero_text', ['city' => showroom_city_name()]) }}</p>
                <div class="hero-actions">
                    <a href="#cars" class="btn btn-gold">{{ __('ui.home.browse') }}</a>
                    <a href="#contact" class="btn btn-outline">{{ __('ui.home.visit') }}</a>
                </div>
            </div>

            <div class="hero-stats">
                <div class="stat-tile">
                    <strong>{{ $stats['available'] }}</strong>
                    <span>{{ __('ui.home.stat_available') }}</span>
                </div>
                <div class="stat-tile">
                    <strong>2015</strong>
                    <span>{{ __('ui.home.stat_since') }}</span>
                </div>
            </div>
        </div>
    </section>

    <section class="section brands-section" id="brands">
        <div class="container">
            <div class="section-head center">
                <div>
                    <span class="section-kicker">{{ __('ui.home.brands_kicker') }}</span>
                    <h2>{{ __('ui.home.brands_title') }}</h2>
                    <p>{{ __('ui.home.brands_text') }}</p>
                </div>
            </div>

            @if ($featuredBrands->isNotEmpty())
                <div class="brand-wall">
                    @foreach ($featuredBrands as $brand)
                        <a href="{{ route('home', ['brand_id' => $brand->id]) }}#cars" class="brand-tile">
                            <span class="brand-tile-name">{{ $brand->name }}</span>
                            <span class="brand-tile-count">{{ __('ui.home.brands_count', ['count' => $brand->available_cars_count]) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section inventory-section" id="cars">
        <div class="container">
            <div class="section-head center">
                <div>
                    <h2>{{ __('ui.home.inventory') }} <span>{{ __('ui.home.inventory_span') }}</span></h2>
                </div>
            </div>

            <form method="GET" action="{{ route('home') }}#cars" class="filter-bar inventory-filter" role="search" aria-label="{{ __('ui.common.filter') }}">
                <div class="field">
                    <label for="home-filter-search">{{ __('ui.home.search') }}</label>
                    <input id="home-filter-search" class="input" type="search" name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="{{ __('ui.home.search_placeholder') }}">
                </div>

                <div class="field">
                    <label for="home-filter-brand">{{ __('ui.home.brand') }}</label>
                    <select id="home-filter-brand" class="input" name="brand_id">
                        <option value="">{{ __('ui.home.all_brands') }}</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((string) ($filters['brand_id'] ?? '') === (string) $brand->id)>
                                {{ $brand->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="home-filter-body">{{ __('ui.home.body') }}</label>
                    <select id="home-filter-body" class="input" name="body_type">
                        <option value="">{{ __('ui.common.all') }}</option>
                        @foreach ($bodyTypes as $bodyType)
                            <option value="{{ $bodyType }}" @selected(($filters['body_type'] ?? '') === $bodyType)>
                                {{ __('ui.enums.body.'.$bodyType) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="home-filter-max-price">{{ __('ui.home.max_price') }}</label>
                    <input id="home-filter-max-price" class="input" type="text" inputmode="numeric" name="max_price"
                           value="{{ $filters['max_price'] ?? '' }}"
                           placeholder="{{ __('ui.home.max_price_placeholder') }}">
                </div>

                <div class="field">
                    <label for="home-filter-sort">{{ __('ui.home.sort') }}</label>
                    <select id="home-filter-sort" class="input" name="sort">
                        <option value="">{{ __('ui.home.sort_default') }}</option>
                        @foreach (['price_asc', 'price_desc', 'year_desc', 'mileage_asc'] as $sortOption)
                            <option value="{{ $sortOption }}" @selected(($filters['sort'] ?? '') === $sortOption)>
                                {{ __('ui.home.sort_'.$sortOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-gold">{{ __('ui.home.apply') }}</button>
                    <a href="{{ route('home') }}#cars" class="btn btn-outline">{{ __('ui.common.reset') }}</a>
                </div>
            </form>

            @if ($cars->isEmpty())
                <div class="empty">
                    <h3 style="margin-bottom: 8px;">{{ __('ui.home.empty_title') }}</h3>
                    <p>{{ __('ui.home.empty_text') }}</p>
                    @if (collect($filters)->except('status')->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty())
                        <p style="margin-top: 14px;">
                            <a href="{{ route('home') }}#cars" class="btn btn-outline btn-sm">{{ __('ui.common.reset') }}</a>
                        </p>
                    @endif
                </div>
            @else
                <div class="cars-grid">
                    @foreach ($cars as $car)
                        @include('partials.car-card', ['car' => $car])
                    @endforeach
                </div>

                {{ $cars->links() }}
            @endif
        </div>
    </section>

    <section class="cta-band">
        <div class="container">
            <h2>{{ __('ui.home.finance_title') }}</h2>
            <p>{{ __('ui.home.finance_text') }}</p>
            <a href="{{ route('finance') }}" class="btn btn-gold">{{ __('ui.nav.finance') }}</a>
        </div>
    </section>

    <section class="section features-section" id="why">
        <div class="container">
            <div class="section-head center">
                <div>
                    <h2>{{ __('ui.home.why') }} <span>{{ __('ui.home.why_span', ['name' => showroom_name()]) }}</span></h2>
                    <p>{{ __('ui.home.why_sub') }}</p>
                </div>
            </div>

            <div class="features-grid">
                <div class="panel feature-panel">
                    <h2>{{ __('ui.home.transparency') }}</h2>
                    <p class="muted">{{ __('ui.home.transparency_text') }}</p>
                </div>
                <div class="panel feature-panel">
                    <h2>{{ __('ui.home.warranty') }}</h2>
                    <p class="muted">{{ __('ui.home.warranty_text') }}</p>
                </div>
                <div class="panel feature-panel">
                    <h2>{{ __('ui.home.handover') }}</h2>
                    <p class="muted">{{ __('ui.home.handover_text') }}</p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const header = document.querySelector('.site-header');

            if (! header) {
                return;
            }

            const update = function () {
                header.classList.toggle('is-scrolled', window.scrollY > 40);
            };

            update();
            window.addEventListener('scroll', update, { passive: true });
        })();
    </script>
@endpush
