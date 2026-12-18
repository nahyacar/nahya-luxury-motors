@extends('layouts.admin')

@section('title', __('ui.admin.sales.create_title'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('ui.admin.sales.create_heading') }}</h1>
            <p>{{ __('ui.admin.sales.create_subtitle') }}</p>
        </div>
        <a href="{{ route('admin.sales.index') }}" class="btn btn-outline">{{ __('ui.admin.sales.back') }}</a>
    </div>

    @php
        $taxReady = showroom_tax_ready();
        $businessType = showroom_business_type();
        $isExemptDealer = $businessType === 'exempt';
        $vatRate = showroom_vat_rate();
        $allocationThreshold = showroom_allocation_threshold();
        $currency = config('app.currency.symbol', '₪');
    @endphp

    @if ($cars->isEmpty())
        <div class="alert alert-error">{{ __('ui.admin.sales.no_cars') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.sales.store') }}" class="panel" id="sale-form">
        @csrf

        <div class="form-grid">
            <div class="field span-2">
                <label>{{ __('ui.admin.sales.car') }} *</label>
                <select name="car_id" id="car_id" class="input" required>
                    <option value="">{{ __('ui.admin.sales.choose_car') }}</option>
                    @foreach ($cars as $car)
                        <option value="{{ $car->id }}"
                                data-price="{{ (float) $car->price }}"
                                data-purchased-from="{{ $car->purchased_from }}"
                                data-cost-price="{{ $car->cost_price }}"
                                @selected(old('car_id') == $car->id)>
                            {{ $car->title }} — {{ $car->stock_no }} ({{ money($car->price) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field span-2">
                <label>{{ __('ui.admin.customers.national_id') }} *</label>
                <div class="input-group">
                    <input type="text" id="national_id" name="national_id" class="input" inputmode="numeric"
                           value="{{ old('national_id') }}" placeholder="000000000" autocomplete="off">
                    <button type="button" class="btn btn-outline" id="lookup-btn">{{ __('ui.admin.sales.lookup') }}</button>
                </div>
                <p class="field-hint" id="lookup-hint">{{ __('ui.admin.sales.lookup_hint') }}</p>
                <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id') }}">
                <div class="lookup-result" id="lookup-result" hidden></div>
            </div>

            <div class="field span-2" id="quick-add" hidden>
                <div class="panel" style="margin: 0; background: var(--bg-soft);">
                    <h3 style="margin-bottom: 12px;">{{ __('ui.admin.sales.quick_add_title') }}</h3>
                    <p class="muted text-sm" style="margin-bottom: 12px;">{{ __('ui.admin.sales.quick_add_hint') }}</p>
                    <div class="alert alert-error" id="quick-error" hidden style="margin-bottom: 12px;"></div>
                    <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
                        <div class="field">
                            <label>{{ __('ui.admin.customers.full_name') }} *</label>
                            <input type="text" id="quick_name" class="input" autocomplete="off">
                        </div>
                        <div class="field">
                            <label>{{ __('ui.admin.customers.phone') }} *</label>
                            <input type="tel" id="quick_phone" class="input" placeholder="052-123-4567" autocomplete="off">
                        </div>
                        <div class="field">
                            <label>{{ __('ui.admin.customers.city') }}</label>
                            <input type="text" id="quick_city" class="input" autocomplete="off">
                        </div>
                        <div class="field">
                            <label>{{ __('ui.admin.customers.address') }}</label>
                            <input type="text" id="quick_address" class="input" autocomplete="off">
                        </div>
                    </div>
                    <div class="form-actions" style="margin-top: 12px;">
                        <button type="button" class="btn btn-gold btn-sm" id="quick-save">{{ __('ui.admin.sales.quick_add_button') }}</button>
                    </div>
                </div>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.sales.sale_price') }} *</label>
                <input type="text" inputmode="numeric" name="sale_price" id="sale_price" class="input number-input"
                       value="{{ old('sale_price') }}" data-money required>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.sales.discount') }}</label>
                <input type="text" inputmode="numeric" name="discount" id="discount" class="input number-input"
                       value="{{ old('discount', 0) }}" data-money>
            </div>

            <div class="field span-3">
                <div class="flex-between" style="margin-bottom: 10px;">
                    <label style="margin: 0;">{{ __('ui.admin.sales.payments_title') }}</label>
                    <button type="button" class="btn btn-outline btn-sm" id="add-payment">+ {{ __('ui.admin.sales.add_payment') }}</button>
                </div>
                <p class="field-hint" style="margin-bottom: 12px;">{{ __('ui.admin.sales.payments_hint') }}</p>
                <div id="payments-list" class="payment-list"></div>
            </div>

            <div class="field span-3">
                <div class="payment-summary">
                    <div>
                        <span class="muted">{{ __('ui.admin.sales.total_preview') }}</span>
                        <strong id="total-preview">{{ money(0) }}</strong>
                    </div>
                    <div>
                        <span class="muted">{{ __('ui.admin.sales.paid_total') }}</span>
                        <strong id="paid-preview">{{ money(0) }}</strong>
                    </div>
                    <div>
                        <span class="muted">{{ __('ui.admin.sales.remaining') }}</span>
                        <strong id="remaining-preview">{{ money(0) }}</strong>
                    </div>
                </div>
            </div>

            <div class="field span-3">
                <div class="panel" style="margin: 0; background: var(--bg-soft);">
                    <h3 style="margin-bottom: 10px;">{{ __('ui.admin.sales.tax_section') }}</h3>
                    <p class="muted text-sm" style="margin-bottom: 12px;">{{ __('ui.admin.sales.tax_section_hint') }}</p>

                    @if (! $taxReady)
                        <div class="alert alert-error" style="margin-bottom: 12px;">
                            {{ __('ui.admin.sales.tax_not_ready') }}
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.settings.index') }}" style="text-decoration: underline;">{{ __('ui.admin.sales.tax_not_ready_link') }}</a>
                            @endif
                        </div>
                    @elseif ($isExemptDealer)
                        <p class="text-sm" style="margin-bottom: 12px; color: var(--gold);">{{ __('ui.admin.sales.exempt_note') }}</p>
                    @endif

                    <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
                        <div class="field" id="vat-track-field">
                            <label for="vat_track">{{ __('ui.admin.sales.vat_track') }}</label>
                            <select name="vat_track" id="vat_track" class="input" @disabled($isExemptDealer)>
                                @if ($isExemptDealer)
                                    <option value="exempt" selected>{{ __('ui.tax.tracks.exempt') }}</option>
                                @else
                                    <option value="standard" @selected(old('vat_track', 'standard') === 'standard')>{{ __('ui.tax.tracks.standard') }}</option>
                                    <option value="margin" @selected(old('vat_track') === 'margin')>{{ __('ui.tax.tracks.margin') }}</option>
                                @endif
                            </select>
                            @if ($isExemptDealer)
                                <input type="hidden" name="vat_track" value="exempt">
                            @endif
                            <span class="muted text-sm">{{ __('ui.admin.sales.vat_track_hint') }}</span>
                        </div>

                        <div class="field" id="purchase-price-field" @if (old('vat_track') !== 'margin') hidden @endif>
                            <label for="purchase_price">{{ __('ui.admin.sales.purchase_price') }}</label>
                            <input type="text" inputmode="numeric" name="purchase_price" id="purchase_price"
                                   class="input number-input" value="{{ old('purchase_price') }}" data-money>
                            <span class="muted text-sm">{{ __('ui.admin.sales.purchase_price_hint') }}</span>
                        </div>

                        <div class="field">
                            <label for="customer_type">{{ __('ui.admin.sales.customer_type') }}</label>
                            <select name="customer_type" id="customer_type" class="input">
                                <option value="private" @selected(old('customer_type', 'private') === 'private')>{{ __('ui.admin.sales.entity_private') }}</option>
                                <option value="business" @selected(old('customer_type') === 'business')>{{ __('ui.admin.sales.entity_business') }}</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="allocation_number">{{ __('ui.admin.sales.allocation_number') }}</label>
                            <input type="text" inputmode="numeric" name="allocation_number" id="allocation_number"
                                   class="input" value="{{ old('allocation_number') }}" dir="ltr" maxlength="9">
                            <span class="muted text-sm">{{ __('ui.admin.sales.allocation_number_hint', ['threshold' => money($allocationThreshold)]) }}</span>
                        </div>

                        <div class="field business-field" id="business-name-field" @if (old('customer_type') !== 'business') hidden @endif>
                            <label for="business_name">{{ __('ui.admin.sales.business_name') }}</label>
                            <input type="text" name="business_name" id="business_name" class="input"
                                   value="{{ old('business_name') }}" maxlength="160" autocomplete="off">
                        </div>

                        <div class="field business-field" id="business-number-field" @if (old('customer_type') !== 'business') hidden @endif>
                            <label for="business_number">{{ __('ui.admin.sales.business_number') }}</label>
                            <input type="text" inputmode="numeric" name="business_number" id="business_number"
                                   class="input" value="{{ old('business_number') }}" dir="ltr" maxlength="9"
                                   placeholder="{{ __('ui.admin.sales.business_number_placeholder') }}">
                            <span class="muted text-sm">{{ __('ui.admin.sales.business_fields_hint') }}</span>
                        </div>

                        <div class="field span-2" id="allocation-warning" hidden>
                            <span class="badge badge-amber">{{ __('ui.admin.sales.allocation_required_warning') }}</span>
                        </div>

                        <div class="field span-2">
                            <div class="payment-summary" style="margin-top: 2px;">
                                <div>
                                    <span class="muted">{{ __('ui.admin.sales.before_vat') }}</span>
                                    <strong id="net-preview">{{ money(0) }}</strong>
                                </div>
                                <div>
                                    <span class="muted" id="vat-label">{{ __('ui.admin.sales.vat_amount', ['rate' => rtrim(rtrim(number_format($vatRate, 2, '.', ''), '0'), '.')]) }}</span>
                                    <strong id="vat-preview">{{ money(0) }}</strong>
                                </div>
                                <div id="margin-preview-wrap" hidden>
                                    <span class="muted">{{ __('ui.admin.sales.margin_profit') }}</span>
                                    <strong id="margin-preview">{{ money(0) }}</strong>
                                </div>
                            </div>
                            <p class="muted text-sm" style="margin-top: 8px;">{{ __('ui.admin.sales.tax_ready') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="field span-3">
                <label>{{ __('ui.admin.sales.notes') }}</label>
                <textarea name="notes" class="input" rows="3">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-gold" @disabled($cars->isEmpty())>{{ __('ui.admin.sales.complete') }}</button>
            <a href="{{ route('admin.sales.index') }}" class="btn btn-outline">{{ __('ui.common.cancel') }}</a>
        </div>
    </form>

    <template id="payment-template">
        <div class="payment-row">
            <div class="field">
                <label>{{ __('ui.admin.sales.payment_method') }}</label>
                <select name="payments[__INDEX__][method]" class="input payment-method">
                    @foreach (['cash', 'bank_transfer', 'check', 'card', 'installment', 'financing'] as $value)
                        <option value="{{ $value }}">{{ __('ui.enums.payment.'.$value) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('ui.admin.sales.amount') }}</label>
                <input type="text" inputmode="numeric" name="payments[__INDEX__][amount]" class="input number-input payment-amount" data-money>
            </div>
            <div class="field">
                <label>{{ __('ui.admin.sales.reference') }}</label>
                <input type="text" name="payments[__INDEX__][reference]" class="input" maxlength="80">
            </div>
            <button type="button" class="btn btn-danger btn-sm remove-payment" aria-label="{{ __('ui.common.delete') }}">×</button>
        </div>
    </template>

    <script>
        const currency = @json(config('app.currency.symbol', '₪'));
        const vatRate = @json((float) $vatRate);
        const allocationThreshold = @json((float) $allocationThreshold);
        const taxReady = @json($taxReady);
        const isExemptDealer = @json($isExemptDealer);
        const vatLabelTemplate = @json(__('ui.admin.sales.vat_amount', ['rate' => '__RATE__']));
        const confirmDeletePayment = @json(__('ui.admin.sales.confirm_delete_payment'));
        const template = document.getElementById('payment-template');
        const list = document.getElementById('payments-list');
        let paymentIndex = 0;

        function digits(value) {
            return (value || '').toString()
                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                .replace(/[^\d.]/g, '');
        }

        function formatNumber(value) {
            const clean = digits(value);
            if (!clean) return '';
            const [whole, ...decimals] = clean.split('.');
            const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return decimals.length ? grouped + '.' + decimals.join('').slice(0, 2) : grouped;
        }

        function numberValue(value) {
            const clean = digits(value);
            return clean ? parseFloat(clean) || 0 : 0;
        }

        function money(value) {
            return currency + value.toLocaleString('en-US', { maximumFractionDigits: 2 });
        }

        function addPaymentRow(method = 'cash', amount = '') {
            const html = template.innerHTML.replace(/__INDEX__/g, paymentIndex++);
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const row = wrapper.firstElementChild;
            row.querySelector('.payment-method').value = method;
            row.querySelector('.payment-amount').value = amount;
            list.appendChild(row);
            bindRow(row);
            updateTotals();
        }

        function bindRow(row) {
            row.querySelectorAll('[data-money]').forEach(input => {
                input.addEventListener('input', () => {
                    input.value = formatNumber(input.value);
                    updateTotals();
                });
            });
            row.querySelector('.remove-payment').addEventListener('click', () => {
                if (!window.confirm(confirmDeletePayment)) {
                    return;
                }

                row.remove();
                updateTotals();
            });
        }

        function updateTotals() {
            const total = Math.max(0, numberValue(document.getElementById('sale_price').value) - numberValue(document.getElementById('discount').value));
            const paid = Array.from(document.querySelectorAll('.payment-amount')).reduce((sum, input) => sum + numberValue(input.value), 0);
            document.getElementById('total-preview').textContent = money(total);
            document.getElementById('paid-preview').textContent = money(paid);
            document.getElementById('remaining-preview').textContent = money(Math.max(0, total - paid));
            updateTaxPreview(total);
        }

        function updateTaxPreview(total) {
            const trackSelect = document.getElementById('vat_track');
            const customerSelect = document.getElementById('customer_type');
            const purchaseField = document.getElementById('purchase-price-field');
            const purchaseInput = document.getElementById('purchase_price');
            const marginWrap = document.getElementById('margin-preview-wrap');

            const selectedTrack = isExemptDealer ? 'exempt' : (trackSelect ? trackSelect.value : 'standard');
            const effectiveTrack = taxReady ? selectedTrack : 'none';

            if (purchaseField) {
                purchaseField.hidden = effectiveTrack !== 'margin';
            }
            if (marginWrap) {
                marginWrap.hidden = effectiveTrack !== 'margin';
            }

            const purchase = purchaseInput ? numberValue(purchaseInput.value) : 0;
            let net = total;
            let vat = 0;
            let margin = 0;

            if (effectiveTrack === 'standard') {
                net = total / (1 + vatRate / 100);
                vat = total - net;
            } else if (effectiveTrack === 'margin') {
                margin = Math.max(0, total - purchase);
                net = margin / (1 + vatRate / 100);
                vat = margin - net;
            }

            const vatLabel = document.getElementById('vat-label');
            if (vatLabel) {
                vatLabel.textContent = vatLabelTemplate.replace('__RATE__', String(Number(vatRate.toFixed(2))));
            }

            document.getElementById('net-preview').textContent = money(Math.round(net * 100) / 100);
            document.getElementById('vat-preview').textContent = money(Math.round(vat * 100) / 100);
            const marginPreview = document.getElementById('margin-preview');
            if (marginPreview) {
                marginPreview.textContent = money(Math.round(margin * 100) / 100);
            }

            const customerType = customerSelect ? customerSelect.value : 'private';
            document.querySelectorAll('.business-field').forEach(field => {
                field.hidden = customerType !== 'business';
            });

            const warning = document.getElementById('allocation-warning');
            const allocation = document.getElementById('allocation_number');
            const allocationDigits = allocation ? digits(allocation.value).replace(/\D/g, '') : '';
            const allocationRequired = taxReady
                && ! isExemptDealer
                && customerType === 'business'
                && effectiveTrack === 'standard'
                && net > allocationThreshold;

            if (warning) {
                warning.hidden = ! (allocationRequired && allocationDigits.length !== 9);
            }
        }

        const carSelect = document.getElementById('car_id');
        const priceInput = document.getElementById('sale_price');
        const discountInput = document.getElementById('discount');

        document.querySelectorAll('[data-money]').forEach(input => {
            input.addEventListener('input', () => {
                input.value = formatNumber(input.value);
                updateTotals();
            });
        });

        carSelect.addEventListener('change', () => {
            const option = carSelect.selectedOptions[0];
            if (option && option.dataset.price) {
                priceInput.value = formatNumber(option.dataset.price);
            }

            const trackSelect = document.getElementById('vat_track');
            const purchaseInput = document.getElementById('purchase_price');

            if (! isExemptDealer && trackSelect) {
                const useMargin = option && option.dataset.purchasedFrom === 'private' && option.dataset.costPrice !== '';
                trackSelect.value = useMargin ? 'margin' : 'standard';

                if (purchaseInput) {
                    purchaseInput.value = useMargin ? formatNumber(option.dataset.costPrice) : '';
                }
            }

            updateTotals();
        });

        const vatTrackSelect = document.getElementById('vat_track');
        if (vatTrackSelect) {
            vatTrackSelect.addEventListener('change', () => {
                const purchaseInput = document.getElementById('purchase_price');
                const option = carSelect.selectedOptions[0];
                if (vatTrackSelect.value === 'margin' && purchaseInput && ! purchaseInput.value && option && option.dataset.costPrice) {
                    purchaseInput.value = formatNumber(option.dataset.costPrice);
                }
                updateTotals();
            });
        }

        document.getElementById('customer_type').addEventListener('change', updateTotals);
        document.getElementById('allocation_number').addEventListener('input', updateTotals);

        document.getElementById('add-payment').addEventListener('click', () => addPaymentRow());

        // Customer lookup by national ID
        const lookupResult = document.getElementById('lookup-result');
        const quickAdd = document.getElementById('quick-add');
        const customerId = document.getElementById('customer_id');
        const nationalId = document.getElementById('national_id');
        const quickError = document.getElementById('quick-error');

        function showQuickError(message) {
            quickError.textContent = message;
            quickError.hidden = false;
        }

        function hideQuickError() {
            quickError.textContent = '';
            quickError.hidden = true;
        }

        function showCustomer(customer) {
            hideQuickError();
            customerId.value = customer.id;
            quickAdd.hidden = true;
            lookupResult.hidden = false;
            lookupResult.className = 'lookup-result found';
            lookupResult.textContent = customer.full_name + ' — ' + (customer.phone || '');

            const typeSelect = document.getElementById('customer_type');
            const businessName = document.getElementById('business_name');
            const businessNumber = document.getElementById('business_number');

            if (typeSelect) {
                typeSelect.value = customer.entity_type === 'business' ? 'business' : 'private';
            }
            if (businessName) {
                businessName.value = customer.business_name || '';
            }
            if (businessNumber) {
                businessNumber.value = customer.business_number || '';
            }
            updateTotals();
        }

        function requireQuickAdd() {
            customerId.value = '';
            quickAdd.hidden = false;
            lookupResult.hidden = false;
            lookupResult.className = 'lookup-result missing';
            lookupResult.textContent = @json(__('ui.admin.sales.lookup_not_found'));
        }

        async function lookupCustomer() {
            hideQuickError();
            const value = nationalId.value.trim();
            if (!value) return;

            const response = await fetch(@json(route('admin.customers.lookup')) + '?national_id=' + encodeURIComponent(value), {
                headers: { 'Accept': 'application/json' },
            });

            if (response.ok) {
                const data = await response.json();
                showCustomer(data.customer);
            } else {
                requireQuickAdd();
            }
        }

        document.getElementById('lookup-btn').addEventListener('click', lookupCustomer);
        nationalId.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                lookupCustomer();
            }
        });

        ['national_id', 'quick_name', 'quick_phone', 'quick_city', 'quick_address'].forEach(id => {
            document.getElementById(id).addEventListener('input', hideQuickError);
        });

        document.getElementById('quick-save').addEventListener('click', async () => {
            const name = document.getElementById('quick_name').value.trim();
            const phone = document.getElementById('quick_phone').value.trim();
            const city = document.getElementById('quick_city').value.trim();
            const address = document.getElementById('quick_address').value.trim();

            if (!name || !phone || !nationalId.value.trim()) {
                showQuickError(@json(__('ui.admin.sales.quick_add_required')));
                return;
            }

            const response = await fetch(@json(route('admin.customers.quick')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({ full_name: name, phone, city, address, national_id: nationalId.value.trim() }),
            });

            if (response.ok) {
                const data = await response.json();
                showCustomer(data.customer);
            } else {
                const data = await response.json().catch(() => ({}));
                showQuickError(data.message || @json(__('ui.admin.sales.quick_add_failed')));
            }
        });

        // Event delegation for dynamically added payment rows.
        list.addEventListener('input', updateTotals);
        addPaymentRow();
        updateTotals();
    </script>
@endsection
