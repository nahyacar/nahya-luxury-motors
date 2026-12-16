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
            updateTotals();
        });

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
