@extends('layouts.public')

@section('title', __('ui.home.meta', ['city' => showroom_city_name()]))
@section('body_class', 'home-page')

@section('content')
    <section class="hero">
        <div class="container">
            <div class="hero-copy">
                <span class="eyebrow">Nahya Luxury Motors</span>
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
                    <p>{{ __('ui.home.inventory_count', ['count' => $cars->total()]) }}</p>
                </div>
            </div>

            @if ($cars->isEmpty())
                <div class="empty">
                    <h3 style="margin-bottom: 8px;">{{ __('ui.home.empty_title') }}</h3>
                    <p>{{ __('ui.home.empty_text') }}</p>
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
            <a href="#contact" class="btn btn-gold">{{ __('ui.home.finance_cta') }}</a>
        </div>
    </section>

    <section class="section" id="about">
        <div class="container">
            <div class="section-head center">
                <div>
                    <span class="section-kicker">{{ __('ui.home.about_kicker') }}</span>
                    <h2>{{ __('ui.home.about_title') }}</h2>
                </div>
            </div>

            <div class="panel" style="max-width: 840px; margin: 0 auto;">
                <p class="muted" style="line-height: 1.95; font-size: 15px; margin: 0;">
                    {{ __('ui.home.about_text', ['city' => showroom_city_name()]) }}
                </p>
            </div>
        </div>
    </section>

    <section class="section features-section" id="why">
        <div class="container">
            <div class="section-head center">
                <div>
                    <h2>{{ __('ui.home.why') }} <span>{{ __('ui.home.why_span') }}</span></h2>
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
