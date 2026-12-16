@extends('layouts.public')

@section('title', __('ui.finance.meta', ['name' => showroom_name()]))

@section('content')
    <section class="finance-hero">
        <div class="container">
            <h1>{{ __('ui.finance.hero_title') }}</h1>
            <p>{{ __('ui.finance.hero_text') }}</p>
        </div>
    </section>

    <section class="section finance-section">
        <div class="container" data-finance-calculator>
            <div class="finance-grid">
                <div class="finance-card finance-form-card">
                    <div class="finance-card-head">
                        <div>
                            <h2>{{ __('ui.finance.details_title') }}</h2>
                            <p>{{ __('ui.finance.details_sub') }}</p>
                        </div>
                        <span class="finance-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M12 11h2M16 11h.01M8 15h2M12 15h2M16 15h.01M8 18h4"/></svg>
                        </span>
                    </div>

                    <div class="finance-divider"></div>

                    <div class="finance-field">
                        <div class="finance-field-head">
                            <label for="finance-price">{{ __('ui.finance.car_price') }}</label>
                            <span class="finance-field-value" dir="ltr" data-price-display>₪200,000</span>
                        </div>
                        <input type="range" id="finance-price" min="50000" max="2000000" step="10000" value="200000"
                               data-finance-price>
                    </div>

                    <div class="finance-field">
                        <div class="finance-field-head">
                            <label for="finance-down">{{ __('ui.finance.down_payment') }}</label>
                            <span class="finance-field-value" dir="ltr" data-down-display>₪50,000</span>
                        </div>
                        <input type="range" id="finance-down" min="0" max="2000000" step="5000" value="50000"
                               data-finance-down>
                    </div>

                    <div class="finance-row">
                        <div class="finance-field">
                            <label for="finance-term">{{ __('ui.finance.term') }}</label>
                            <select class="input" id="finance-term" data-finance-term>
                                @foreach ([12, 24, 36, 48, 60, 72, 84] as $months)
                                    <option value="{{ $months }}" @selected($months === 60)>{{ __('ui.finance.term_months', ['months' => $months]) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="finance-field">
                            <label for="finance-rate">{{ __('ui.finance.annual_rate') }}</label>
                            <input class="input" type="number" id="finance-rate" min="0" max="30" step="0.1"
                                   value="6.9" inputmode="decimal" data-finance-rate>
                        </div>
                    </div>
                </div>

                <div class="finance-card finance-result-card">
                    <span class="finance-result-kicker">{{ __('ui.finance.result_kicker') }}</span>
                    <div class="finance-monthly"><span dir="ltr" data-monthly>₪3,956</span></div>
                    <div class="finance-period" data-period>{{ __('ui.finance.per_month', ['months' => 60]) }}</div>

                    <div class="finance-result-divider"></div>

                    <div class="finance-stats">
                        <div class="finance-stat">
                            <span>{{ __('ui.finance.total_payments') }}</span>
                            <strong dir="ltr" data-total-payments>₪237,368</strong>
                        </div>
                        <div class="finance-stat">
                            <span>{{ __('ui.finance.total_interest') }}</span>
                            <strong class="finance-stat-interest" dir="ltr" data-total-interest>₪87,368</strong>
                        </div>
                    </div>

                    <div class="finance-actions">
                        <a href="{{ whatsapp_url(__('ui.finance.offer_message')) }}" target="_blank" rel="noopener"
                           class="btn btn-gold">{{ __('ui.finance.offer_cta') }}</a>
                        <a href="{{ phone_href(showroom_contact('phone')) }}" class="btn finance-call-btn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 3h2.3l1.4 4.2-1.9 1.5a14.7 14.7 0 0 0 6.9 6.9l1.5-1.9L21 15.1v2.3a2.6 2.6 0 0 1-2.8 2.6A17.6 17.6 0 0 1 4 5.8 2.6 2.6 0 0 1 6.6 3Z"/></svg>
                            {{ __('ui.finance.call_cta') }}
                        </a>
                    </div>

                    <p class="finance-disclaimer">{{ __('ui.finance.disclaimer') }}</p>
                </div>
            </div>

            <div class="finance-trust">
                <div class="finance-trust-item">
                    <span class="finance-trust-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
                    </span>
                    <strong>{{ __('ui.finance.badge_transparent') }}</strong>
                </div>
                <div class="finance-trust-item">
                    <span class="finance-trust-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <strong>{{ __('ui.finance.badge_approval') }}</strong>
                </div>
                <div class="finance-trust-item">
                    <span class="finance-trust-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 3 5 6v5c0 4.4 2.9 8.4 7 9.5 4.1-1.1 7-5.1 7-9.5V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <strong>{{ __('ui.finance.badge_no_risk') }}</strong>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const root = document.querySelector('[data-finance-calculator]');

            if (!root) {
                return;
            }

            const currency = @json(config('app.currency.symbol', '₪'));
            const periodTemplate = @json(__('ui.finance.per_month'));
            const price = root.querySelector('[data-finance-price]');
            const down = root.querySelector('[data-finance-down]');
            const term = root.querySelector('[data-finance-term]');
            const rate = root.querySelector('[data-finance-rate]');

            const priceDisplay = root.querySelector('[data-price-display]');
            const downDisplay = root.querySelector('[data-down-display]');
            const monthlyDisplay = root.querySelector('[data-monthly]');
            const periodDisplay = root.querySelector('[data-period]');
            const totalDisplay = root.querySelector('[data-total-payments]');
            const interestDisplay = root.querySelector('[data-total-interest]');

            function formatMoney(value) {
                return currency + Math.round(value).toLocaleString('en-US');
            }

            function updateSliderFill(input) {
                const min = parseFloat(input.min) || 0;
                const max = parseFloat(input.max) || 0;
                const value = parseFloat(input.value) || 0;
                const percent = max > min ? ((value - min) / (max - min)) * 100 : 0;

                input.style.setProperty('--fill', percent + '%');
            }

            function calculate() {
                const priceValue = parseFloat(price.value) || 0;

                down.max = String(priceValue);
                if (parseFloat(down.value) > priceValue) {
                    down.value = String(priceValue);
                }

                const downValue = parseFloat(down.value) || 0;
                const months = parseInt(term.value, 10) || 0;
                const annualRate = Math.max(0, parseFloat(rate.value) || 0);
                const principal = Math.max(0, priceValue - downValue);
                const monthlyRate = annualRate / 100 / 12;

                let monthly = 0;

                if (principal > 0 && months > 0) {
                    monthly = monthlyRate === 0
                        ? principal / months
                        : principal * monthlyRate / (1 - Math.pow(1 + monthlyRate, -months));
                }

                const total = monthly * months;
                const interest = Math.max(0, total - principal);

                priceDisplay.textContent = formatMoney(priceValue);
                downDisplay.textContent = formatMoney(downValue);
                monthlyDisplay.textContent = formatMoney(monthly);
                totalDisplay.textContent = formatMoney(total);
                interestDisplay.textContent = formatMoney(interest);
                periodDisplay.textContent = periodTemplate.replace(':months', String(months));

                updateSliderFill(price);
                updateSliderFill(down);
            }

            [price, down, term, rate].forEach(function (input) {
                input.addEventListener('input', calculate);
                input.addEventListener('change', calculate);
            });

            calculate();
        })();
    </script>
@endpush
