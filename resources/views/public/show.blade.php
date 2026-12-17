@extends('layouts.public')

@section('title', $car->title.' — '.showroom_name())

@php
    $statusClasses = ['available' => 'badge-green', 'reserved' => 'badge-amber', 'sold' => 'badge-red'];
    $galleryImages = $car->images->sortBy('sort_order')->values();
    $primaryIndex = $galleryImages->search(fn ($item) => $item->is_primary);
    $primaryIndex = $primaryIndex === false ? 0 : $primaryIndex;
    $image = $galleryImages->get($primaryIndex);
@endphp

@section('content')
    <div class="container">
        <div class="breadcrumb">
            <a href="{{ route('home') }}">{{ __('ui.nav.home') }}</a>
            <span>/</span>
            <a href="{{ route('home') }}#cars">{{ __('ui.nav.browse') }}</a>
            <span>/</span>
            <span class="current">{{ $car->title }}</span>
        </div>

        <div class="detail-grid">
            <div>
                <div class="gallery" id="car-gallery" data-start-index="{{ $primaryIndex }}">
                    <div class="gallery-main">
                        @if ($image)
                            <img id="gallery-image" src="{{ $image->url }}" alt="{{ $car->title }}">

                            @if ($galleryImages->count() > 1)
                                <button type="button" class="gallery-nav gallery-nav-prev" data-gallery-prev aria-label="{{ __('ui.car.previous_photo') }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ locale_dir() === 'rtl' ? 'M9 6l6 6-6 6' : 'M15 6l-6 6 6 6' }}"/></svg>
                                </button>
                                <button type="button" class="gallery-nav gallery-nav-next" data-gallery-next aria-label="{{ __('ui.car.next_photo') }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ locale_dir() === 'rtl' ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6' }}"/></svg>
                                </button>
                                <span class="gallery-counter" id="gallery-counter"
                                      data-template="{{ __('ui.car.photo_counter', ['current' => '__CURRENT__', 'total' => '__TOTAL__']) }}">
                                    {{ __('ui.car.photo_counter', ['current' => $primaryIndex + 1, 'total' => $galleryImages->count()]) }}
                                </span>
                            @endif
                        @else
                            <div style="aspect-ratio: 16/10; display: grid; place-items: center; color: var(--muted);">{{ __('ui.car.no_image') }}</div>
                        @endif
                    </div>

                    @if ($galleryImages->count() > 1)
                        <div class="gallery-thumbs">
                            @foreach ($galleryImages as $index => $item)
                                <button type="button"
                                        class="gallery-thumb {{ $index === $primaryIndex ? 'active' : '' }}"
                                        data-gallery-thumb
                                        data-src="{{ $item->url }}"
                                        data-index="{{ $index }}"
                                        aria-label="{{ __('ui.car.photo_thumbnail', ['number' => $index + 1]) }}">
                                    <img src="{{ $item->url }}" alt="" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div style="display: flex; gap: 8px; margin-top: 16px; flex-wrap: wrap;">
                    <span class="badge {{ $statusClasses[$car->status] ?? 'badge-muted' }}">{{ __('ui.enums.status.'.$car->status) }}</span>
                    <span class="badge badge-muted">{{ __('ui.enums.condition.'.$car->condition) }}</span>
                    @if ($car->is_featured)
                        <span class="badge badge-gold">{{ __('ui.car.featured') }}</span>
                    @endif
                    <span class="badge badge-muted">{{ __('ui.car.stock_no') }}: {{ $car->stock_no }}</span>
                </div>

                <h1 class="detail-title">{{ $car->title }}</h1>
                <p class="muted">{{ $car->brand->display_name }} — {{ $car->carModel?->display_name }} — {{ __('ui.car.year') }} {{ $car->year }}</p>

                <div class="specs">
                    <div class="spec"><span>{{ __('ui.car.year') }}</span><strong>{{ $car->year }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.mileage') }}</span><strong>{{ number_format($car->mileage) }} {{ __('ui.common.km') }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.previous_owners') }}</span><strong>{{ $car->previous_owners !== null ? $car->previous_owners : '—' }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.transmission') }}</span><strong>{{ __('ui.enums.transmission.'.$car->transmission) }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.fuel') }}</span><strong>{{ __('ui.enums.fuel.'.$car->fuel_type) }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.body') }}</span><strong>{{ __('ui.enums.body.'.$car->body_type) }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.color') }}</span><strong>{{ $car->color }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.engine') }}</span><strong>{{ $car->engine ?: '—' }}@if ($car->drivetrain) <span class="badge badge-gold" style="margin-inline-start: 6px;">{{ drive_label($car->drivetrain) }}</span>@endif</strong></div>
                    <div class="spec"><span>{{ __('ui.car.power') }}</span><strong>{{ $car->horsepower ? $car->horsepower.' '.__('ui.common.hp') : '—' }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.seats') }}</span><strong>{{ $car->seats }}</strong></div>
                    <div class="spec"><span>{{ __('ui.car.brand') }}</span><strong>{{ $car->brand->display_name }}</strong></div>
                </div>
            </div>

            <div>
                <div class="side-card">
                    <h3>{{ __('ui.car.price_note') }}</h3>
                    <span class="price">{{ money($car->price) }}</span>
                    @if ($car->hasDiscount())
                        <span class="price-original">{{ money($car->original_price) }}</span>
                    @endif

                    @if ($car->status === 'available')
                        <form method="POST" action="{{ route('inquiries.store') }}">
                            @csrf
                            <input type="hidden" name="car_id" value="{{ $car->id }}">
                            <h3 style="margin-bottom: 12px;">{{ __('ui.car.inquiry') }}</h3>

                            <div class="field" style="margin-bottom: 10px;">
                                <label>{{ __('ui.car.name') }}</label>
                                <input type="text" name="name" class="input" value="{{ old('name') }}" required>
                            </div>
                            <div class="field" style="margin-bottom: 10px;">
                                <label>{{ __('ui.car.phone') }}</label>
                                <input type="text" name="phone" class="input" value="{{ old('phone') }}" required>
                            </div>
                            <div class="field" style="margin-bottom: 10px;">
                                <label>{{ __('ui.car.preferred_contact') }}</label>
                                <select name="preferred_contact_time" class="input">
                                    <option value="">{{ __('ui.car.contact_any_time') }}</option>
                                    @foreach (['today', 'tomorrow', 'morning', 'afternoon', 'evening'] as $slot)
                                        <option value="{{ $slot }}" @selected(old('preferred_contact_time') === $slot)>{{ __('ui.enums.contact_time.'.$slot) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field" style="margin-bottom: 10px;">
                                <label>{{ __('ui.car.message') }}</label>
                                <textarea name="message" class="input" rows="3" required>{{ old('message') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-outline btn-block">{{ __('ui.car.send_inquiry') }}</button>
                        </form>
                    @else
                        <div class="alert alert-error" style="margin-bottom: 0;">
                            {{ __('ui.car.unavailable', ['status' => __('ui.enums.status.'.$car->status)]) }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($similar->isNotEmpty())
            <section class="section" style="padding-top: 10px;">
                <div class="section-head">
                    <div>
                        <h2>{{ __('ui.car.similar') }} <span>{{ __('ui.car.similar_span') }}</span></h2>
                        <p>{{ __('ui.car.same_brand') }}</p>
                    </div>
                </div>
                <div class="cars-grid">
                    @foreach ($similar as $item)
                        @include('partials.car-card', ['car' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const gallery = document.getElementById('car-gallery');
            const image = document.getElementById('gallery-image');

            if (! gallery || ! image) {
                return;
            }

            const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));

            if (thumbs.length < 2) {
                return;
            }

            const counter = document.getElementById('gallery-counter');
            const prev = gallery.querySelector('[data-gallery-prev]');
            const next = gallery.querySelector('[data-gallery-next]');
            const template = counter ? counter.dataset.template : '__CURRENT__ / __TOTAL__';
            let current = parseInt(gallery.dataset.startIndex || '0', 10) || 0;

            function render(index) {
                current = (index + thumbs.length) % thumbs.length;
                image.src = thumbs[current].dataset.src;

                thumbs.forEach(function (thumb, position) {
                    thumb.classList.toggle('active', position === current);
                });

                if (counter) {
                    counter.textContent = template
                        .replace('__CURRENT__', String(current + 1))
                        .replace('__TOTAL__', String(thumbs.length));
                }
            }

            if (prev) {
                prev.addEventListener('click', function () { render(current - 1); });
            }

            if (next) {
                next.addEventListener('click', function () { render(current + 1); });
            }

            thumbs.forEach(function (thumb, index) {
                thumb.addEventListener('click', function () { render(index); });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                    return;
                }

                const rtl = document.documentElement.dir === 'rtl';
                const forward = rtl ? event.key === 'ArrowLeft' : event.key === 'ArrowRight';
                render(forward ? current + 1 : current - 1);
            });
        })();
    </script>
@endpush
