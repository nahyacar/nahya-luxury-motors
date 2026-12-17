@php
    $statusClasses = ['available' => 'badge-green', 'reserved' => 'badge-amber', 'sold' => 'badge-red'];

    $cardImages = $car->relationLoaded('images')
        ? $car->images->take(6)->values()
        : collect();

    if ($cardImages->isEmpty() && $car->relationLoaded('primaryImage') && $car->primaryImage) {
        $cardImages = collect([$car->primaryImage]);
    }
@endphp

<article class="car-card">
    <div class="car-media">
        @if ($cardImages->isNotEmpty())
            <div class="car-gal" data-car-gal>
                @foreach ($cardImages as $index => $image)
                    <a href="{{ route('cars.show', $car) }}"
                       class="car-gal-slide {{ $index === 0 ? 'is-on' : '' }}"
                       data-car-slide>
                        <img src="{{ $image->url }}" alt="{{ $car->title }}" @if ($index > 0) loading="lazy" @endif>
                    </a>
                @endforeach

                @if ($cardImages->count() > 1)
                    <button type="button" class="car-gal-arrow prev" data-car-prev
                            aria-label="{{ __('ui.car.previous_photo') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ locale_dir() === 'rtl' ? 'M9 6l6 6-6 6' : 'M15 6l-6 6 6 6' }}"/></svg>
                    </button>
                    <button type="button" class="car-gal-arrow next" data-car-next
                            aria-label="{{ __('ui.car.next_photo') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ locale_dir() === 'rtl' ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6' }}"/></svg>
                    </button>

                    <div class="car-gal-dots" aria-label="{{ __('ui.car.gallery') }}">
                        @foreach ($cardImages as $index => $image)
                            <button type="button"
                                    class="{{ $index === 0 ? 'is-on' : '' }}"
                                    data-car-dot="{{ $index }}"
                                    aria-label="{{ __('ui.car.photo_thumbnail', ['number' => $index + 1]) }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <a href="{{ route('cars.show', $car) }}" class="car-media-empty">
                {{ __('ui.car.no_image') }}
            </a>
        @endif

        @if ($car->status !== 'available')
            <div class="car-flags">
                <span class="badge badge-status {{ $statusClasses[$car->status] ?? 'badge-muted' }}">{{ __('ui.enums.status.'.$car->status) }}</span>
            </div>
        @endif
    </div>

    <div class="car-body">
        <div class="car-top">
            <div class="car-heading">
                <a href="{{ route('cars.show', $car) }}" class="car-title-link"><h3 class="car-title">{{ $car->title }}</h3></a>
                <div class="car-sub">
                    <span class="car-sub-year">{{ $car->year }}</span>
                    <span class="car-sub-sep" aria-hidden="true">·</span>
                    <span>{{ __('ui.enums.fuel.'.$car->fuel_type) }}</span>
                </div>
            </div>

            <div class="car-price">
                <span class="price-value">{{ money($car->price) }}</span>
                @if ($car->hasDiscount())
                    <span class="price-original">{{ money($car->original_price) }}</span>
                @endif
            </div>
        </div>

        <div class="car-chips">
            <span class="car-chip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5a7 7 0 0 0-7 7h2a5 5 0 0 1 10 0h2a7 7 0 0 0-7-7Z"/><path d="M12 12l3-3"/><circle cx="12" cy="12" r="1.6"/></svg>
                {{ number_format($car->mileage) }} {{ __('ui.common.km') }}
            </span>
            <span class="car-chip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5v14M6 12h6a3 3 0 0 0 3-3V5M18 5v14"/><circle cx="6" cy="5" r="1.5"/><circle cx="18" cy="5" r="1.5"/></svg>
                {{ __('ui.enums.transmission.'.$car->transmission) }}
            </span>
            <span class="car-chip">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3s5 5.4 5 9a5 5 0 0 1-10 0c0-3.6 5-9 5-9Z"/></svg>
                {{ __('ui.enums.fuel.'.$car->fuel_type) }}
            </span>
        </div>

        <div class="car-footer">
            <a href="{{ route('cars.show', $car) }}" class="view-car">
                {{ __('ui.common.details') }}
                <svg class="chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 7 14.5 12 9.5 17"/></svg>
            </a>
        </div>
    </div>
</article>

@once
    @push('scripts')
        <script>
            (function () {
                document.querySelectorAll('[data-car-gal]').forEach(function (gallery) {
                    const slides = Array.from(gallery.querySelectorAll('[data-car-slide]'));
                    const dots = Array.from(gallery.querySelectorAll('[data-car-dot]'));
                    const prev = gallery.querySelector('[data-car-prev]');
                    const next = gallery.querySelector('[data-car-next]');
                    let current = 0;

                    if (slides.length < 2) {
                        return;
                    }

                    function show(index) {
                        current = (index + slides.length) % slides.length;

                        slides.forEach(function (slide, position) {
                            slide.classList.toggle('is-on', position === current);
                        });

                        dots.forEach(function (dot, position) {
                            dot.classList.toggle('is-on', position === current);
                        });
                    }

                    if (prev) {
                        prev.addEventListener('click', function (event) {
                            event.preventDefault();
                            show(current - 1);
                        });
                    }

                    if (next) {
                        next.addEventListener('click', function (event) {
                            event.preventDefault();
                            show(current + 1);
                        });
                    }

                    dots.forEach(function (dot) {
                        dot.addEventListener('click', function (event) {
                            event.preventDefault();
                            show(parseInt(dot.dataset.carDot || '0', 10));
                        });
                    });
                });
            })();
        </script>
    @endpush
@endonce
