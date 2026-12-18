@extends('layouts.admin')

@section('title', $car->exists ? __('ui.admin.form.title_edit') : __('ui.admin.form.title_create'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $car->exists ? __('ui.admin.form.heading_edit') : __('ui.admin.form.heading_create') }}</h1>
            <p>{{ $car->exists ? $car->title : __('ui.admin.form.subtitle_create') }}</p>
        </div>
        <a href="{{ route('admin.cars.index') }}" class="btn btn-outline">{{ __('ui.admin.form.back') }}</a>
    </div>

    <form method="POST"
          action="{{ $car->exists ? route('admin.cars.update', $car) : route('admin.cars.store') }}"
          enctype="multipart/form-data"
          class="panel">
        @csrf
        @if ($car->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field span-3">
                <label for="car-license-plate">{{ __('ui.admin.form.license_plate') }}</label>
                <div class="input-group">
                    <input type="text" id="car-license-plate" name="license_plate" class="input" value="{{ old('license_plate', $car->license_plate) }}" placeholder="{{ __('ui.admin.form.license_plate_placeholder') }}" inputmode="numeric" autocomplete="off" dir="ltr" maxlength="20">
                    <button type="button" class="btn btn-gold" id="car-plate-lookup-btn" data-endpoint="{{ route('admin.cars.lookup-plate') }}" data-loading-label="{{ __('ui.admin.form.lookup_loading') }}">{{ __('ui.admin.form.lookup_plate') }}</button>
                </div>
                <p class="field-hint">{{ __('ui.admin.form.license_plate_hint') }}</p>
                <div class="lookup-result" id="car-plate-lookup-result" role="status" aria-live="polite" hidden></div>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.stock_no') }}</label>
                <input type="text" name="stock_no" class="input" value="{{ old('stock_no', $car->stock_no) }}" placeholder="{{ __('ui.admin.form.auto_generated') }}">
            </div>

            <div class="field">
                <label for="car-brand">{{ __('ui.admin.form.brand') }} *</label>
                <div class="combo" data-combo data-combo-name="brand"
                     data-placeholder="{{ __('ui.admin.form.search_brand') }}"
                     data-required-message="{{ __('ui.admin.form.brand_required') }}">
                    <div class="combo-control">
                        <input type="text" id="car-brand" class="input combo-input" autocomplete="off"
                               placeholder="{{ __('ui.admin.form.search_brand') }}"
                               role="combobox" aria-expanded="false" aria-controls="car-brand-list"
                               aria-autocomplete="list" required>
                        <button type="button" class="combo-toggle" tabindex="-1"
                                aria-label="{{ __('ui.admin.form.toggle_list') }}" data-combo-toggle>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="brand_id" value="{{ old('brand_id', $car->brand_id) }}">
                    <ul class="combo-list" id="car-brand-list" role="listbox" hidden></ul>
                    <p class="combo-empty" hidden>{{ __('ui.admin.form.no_matches') }}</p>
                </div>
            </div>

            <div class="field">
                <label for="car-model">{{ __('ui.admin.form.model') }}</label>
                <div class="combo" data-combo data-combo-name="model"
                     data-placeholder="{{ __('ui.admin.form.search_model') }}"
                     data-empty-placeholder="{{ __('ui.admin.form.choose_brand_first') }}">
                    <div class="combo-control">
                        <input type="text" id="car-model" class="input combo-input" autocomplete="off"
                               placeholder="{{ __('ui.admin.form.choose_brand_first') }}"
                               role="combobox" aria-expanded="false" aria-controls="car-model-list"
                               aria-autocomplete="list">
                        <button type="button" class="combo-toggle" tabindex="-1"
                                aria-label="{{ __('ui.admin.form.toggle_list') }}" data-combo-toggle>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="car_model_id" value="{{ old('car_model_id', $car->car_model_id) }}">
                    <ul class="combo-list" id="car-model-list" role="listbox" hidden></ul>
                    <p class="combo-empty" hidden>{{ __('ui.admin.form.no_matches') }}</p>
                </div>
            </div>

            <div class="field span-2">
                <label>{{ __('ui.admin.form.ad_title') }} *</label>
                <input type="text" name="title" class="input" value="{{ old('title', $car->title) }}" placeholder="{{ __('ui.admin.form.ad_title_placeholder') }}" required>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.year') }} *</label>
                <input type="number" name="year" class="input" value="{{ old('year', $car->year) }}" min="1990" max="{{ date('Y') + 1 }}" required>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.price') }} *</label>
                <input type="text" inputmode="numeric" name="price" class="input number-input" value="{{ old('price', $car->price) }}" data-money required>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.original_price') }}</label>
                <input type="text" inputmode="numeric" name="original_price" class="input number-input" value="{{ old('original_price', $car->original_price) }}" data-money>
                <p class="muted text-sm" style="margin-top: 6px;">{{ __('ui.admin.form.original_price_hint') }}</p>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.cost_price') }}</label>
                <input type="text" inputmode="numeric" name="cost_price" class="input number-input" value="{{ old('cost_price', $car->cost_price) }}" data-money>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.mileage') }} *</label>
                <input type="text" inputmode="numeric" name="mileage" class="input number-input" value="{{ old('mileage', $car->mileage) }}" data-integer required>
            </div>

            <div class="field">
                <label for="car-purchased-from">{{ __('ui.admin.form.purchased_from') }}</label>
                <select id="car-purchased-from" name="purchased_from" class="input">
                    @foreach (['private', 'dealer', 'auction'] as $value)
                        <option value="{{ $value }}" @selected(old('purchased_from', $car->purchased_from ?? 'dealer') === $value)>
                            {{ __('ui.enums.purchased_from.'.$value) }}
                        </option>
                    @endforeach
                </select>
                <p class="muted text-sm" style="margin-top: 6px;">{{ __('ui.admin.form.purchased_from_hint') }}</p>
            </div>

            <div class="field">
                <label for="car-purchase-date">{{ __('ui.admin.form.purchase_date') }}</label>
                <input type="date" id="car-purchase-date" name="purchase_date" class="input"
                       value="{{ old('purchase_date', $car->purchase_date?->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label for="car-purchase-invoice">{{ __('ui.admin.form.purchase_invoice_no') }}</label>
                <input type="text" id="car-purchase-invoice" name="purchase_invoice_no" class="input"
                       value="{{ old('purchase_invoice_no', $car->purchase_invoice_no) }}" maxlength="40"
                       placeholder="{{ __('ui.admin.form.purchase_invoice_no_placeholder') }}">
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.previous_owners') }}</label>
                <input type="number" name="previous_owners" class="input" value="{{ old('previous_owners', $car->previous_owners) }}" min="0" max="99" placeholder="0">
                <p class="muted text-sm" style="margin-top: 6px;">{{ __('ui.admin.form.previous_owners_hint') }}</p>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.transmission') }} *</label>
                <select name="transmission" class="input" required>
                    @foreach (['automatic', 'manual'] as $value)
                        <option value="{{ $value }}" @selected(old('transmission', $car->transmission) === $value)>{{ __('ui.enums.transmission.'.$value) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.fuel') }} *</label>
                <select name="fuel_type" class="input" required>
                    @foreach (['petrol', 'diesel', 'hybrid', 'electric'] as $value)
                        <option value="{{ $value }}" @selected(old('fuel_type', $car->fuel_type) === $value)>{{ __('ui.enums.fuel.'.$value) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.body') }} *</label>
                <select name="body_type" class="input" required>
                    @foreach (['sedan', 'suv', 'coupe', 'convertible', 'hatchback', 'pickup'] as $value)
                        <option value="{{ $value }}" @selected(old('body_type', $car->body_type) === $value)>{{ __('ui.enums.body.'.$value) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.color') }} *</label>
                <input type="text" name="color" class="input" value="{{ old('color', $car->color) }}" required>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.engine') }}</label>
                <div class="input-group">
                    <input type="text" name="engine" class="input" value="{{ old('engine', $car->engine) }}" placeholder="4.0L V8 Biturbo">
                    <select name="drivetrain" class="input" style="flex: 0 0 110px; max-width: 110px;" aria-label="{{ __('ui.admin.form.drivetrain') }}">
                        @foreach (['4x2', '4x4'] as $value)
                            <option value="{{ $value }}" @selected(old('drivetrain', $car->drivetrain ?: '4x2') === $value)>{{ drive_label($value) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.power') }}</label>
                <input type="number" name="horsepower" class="input" value="{{ old('horsepower', $car->horsepower) }}" min="0">
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.seats') }}</label>
                <input type="number" name="seats" class="input" value="{{ old('seats', $car->seats) }}" min="1" max="20">
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.status') }} *</label>
                <select name="status" class="input" required>
                    @foreach (['available', 'reserved', 'sold'] as $value)
                        <option value="{{ $value }}" @selected(old('status', $car->status) === $value)>{{ __('ui.enums.status.'.$value) }}</option>
                    @endforeach
                </select>
                @if ($car->status === 'sold')
                    <p class="muted text-sm" style="margin-top: 6px;">{{ __('ui.admin.form.return_to_stock_note') }}</p>
                @endif
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.condition') }} *</label>
                <select name="condition" class="input" required>
                    @foreach (['used', 'new'] as $value)
                        <option value="{{ $value }}" @selected(old('condition', $car->condition) === $value)>{{ __('ui.enums.condition.'.$value) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>{{ __('ui.admin.form.featured') }}</label>
                <label style="display: flex; align-items: center; gap: 8px; color: var(--text);">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $car->is_featured)) style="width: 18px; height: 18px;">
                    {{ __('ui.admin.form.featured_hint') }}
                </label>
            </div>

            <div class="field span-3">
                <label>{{ __('ui.admin.form.images') }}</label>
                <input type="file" name="images[]" id="car-images-input" class="input" accept="image/jpeg,image/png,image/webp" multiple
                       data-preview-count="{{ __('ui.admin.form.image_selected', ['count' => '__COUNT__']) }}"
                       data-preview-remove="{{ __('ui.admin.form.image_remove') }}">
                <p class="muted text-sm" style="margin-top: 6px;">{{ __('ui.admin.form.image_limit') }} {{ __('ui.admin.form.image_add_hint') }}</p>
                <p class="muted text-sm" id="car-images-count" hidden></p>
                <div id="car-images-preview" class="image-preview"></div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-gold">{{ $car->exists ? __('ui.admin.form.save') : __('ui.admin.form.create') }}</button>
            <a href="{{ route('admin.cars.index') }}" class="btn btn-outline">{{ __('ui.admin.form.cancel') }}</a>
        </div>
    </form>

    @if ($car->exists && $car->images->isNotEmpty())
        <div class="panel" style="margin-top: 22px;">
            <div class="section-head" style="margin-bottom: 4px;">
                <div>
                    <h2>{{ __('ui.admin.form.gallery') }}</h2>
                    <p>{{ __('ui.admin.form.current_images') }} ({{ $car->images->count() }})</p>
                </div>
            </div>

            <div class="admin-gallery">
                @foreach ($car->images->sortBy('sort_order') as $image)
                    <figure class="admin-gallery-item">
                        <img src="{{ $image->url }}" alt="{{ $car->title }}">

                        @if ($image->is_primary)
                            <span class="badge badge-gold admin-gallery-badge">{{ __('ui.admin.form.primary') }}</span>
                        @endif

                        <figcaption class="admin-gallery-actions">
                            @unless ($image->is_primary)
                                <button type="submit" form="image-primary-{{ $image->id }}" class="btn btn-outline btn-sm">
                                    {{ __('ui.admin.form.set_primary') }}
                                </button>
                            @endunless

                            <button type="submit" form="image-move-{{ $image->id }}" name="direction" value="previous" class="btn btn-outline btn-sm" dir="ltr" title="{{ __('ui.admin.form.move_previous') }}">{{ locale_dir() === 'rtl' ? '→' : '←' }}</button>
                            <button type="submit" form="image-move-{{ $image->id }}" name="direction" value="next" class="btn btn-outline btn-sm" dir="ltr" title="{{ __('ui.admin.form.move_next') }}">{{ locale_dir() === 'rtl' ? '←' : '→' }}</button>
                            <button type="submit" form="image-delete-{{ $image->id }}" class="btn btn-danger btn-sm"
                                    onclick="return confirm('{{ __('ui.admin.form.confirm_delete_image') }}');">
                                {{ __('ui.admin.form.delete_image') }}
                            </button>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>

        @foreach ($car->images as $image)
            <form id="image-primary-{{ $image->id }}" method="POST" action="{{ route('admin.cars.images.primary', [$car, $image]) }}" hidden>
                @csrf
                @method('PATCH')
            </form>
            <form id="image-move-{{ $image->id }}" method="POST" action="{{ route('admin.cars.images.move', [$car, $image]) }}" hidden>
                @csrf
                @method('PATCH')
            </form>
            <form id="image-delete-{{ $image->id }}" method="POST" action="{{ route('admin.cars.images.destroy', [$car, $image]) }}" hidden>
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif

    <script type="application/json" id="car-catalog-data">@json($catalog)</script>
@endsection

@push('scripts')
    <script>
        (function () {
            const input = document.getElementById('car-images-input');
            const preview = document.getElementById('car-images-preview');
            const counter = document.getElementById('car-images-count');

            if (! input || ! preview) {
                return;
            }

            const chosen = [];
            const countTemplate = input.dataset.previewCount || ':count';
            const removeLabel = input.dataset.previewRemove || 'Remove';

            const render = function () {
                preview.innerHTML = '';
                const transfer = typeof DataTransfer === 'function' ? new DataTransfer() : null;

                chosen.forEach(function (file, index) {
                    if (transfer) {
                        transfer.items.add(file);
                    }

                    const item = document.createElement('figure');
                    item.className = 'image-preview-item';

                    const image = document.createElement('img');
                    image.src = URL.createObjectURL(file);
                    image.alt = file.name;
                    image.onload = function () {
                        URL.revokeObjectURL(image.src);
                    };

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'image-preview-remove';
                    remove.textContent = '×';
                    remove.title = removeLabel;
                    remove.setAttribute('aria-label', removeLabel);
                    remove.addEventListener('click', function () {
                        chosen.splice(index, 1);
                        render();
                    });

                    item.appendChild(image);
                    item.appendChild(remove);
                    preview.appendChild(item);
                });

                // Keep the real file input in sync so the form submits every picked photo.
                if (transfer) {
                    input.files = transfer.files;
                }

                if (counter) {
                    counter.hidden = chosen.length === 0;
                    counter.textContent = countTemplate.replace('__COUNT__', chosen.length);
                }
            };

            // Each pick adds to the previous ones, so photos can be selected
            // one after another and uploaded with a single save.
            input.addEventListener('change', function () {
                Array.from(input.files).forEach(function (file) {
                    if (! file.type.startsWith('image/')) {
                        return;
                    }

                    const duplicate = chosen.some(function (existing) {
                        return existing.name === file.name
                            && existing.size === file.size
                            && existing.lastModified === file.lastModified;
                    });

                    if (! duplicate) {
                        chosen.push(file);
                    }
                });

                render();
            });
        })();
    </script>

    <script>
        (function () {
            const dataEl = document.getElementById('car-catalog-data');
            const brandRoot = document.querySelector('[data-combo-name="brand"]');
            const modelRoot = document.querySelector('[data-combo-name="model"]');

            if (! dataEl || ! brandRoot || ! modelRoot) {
                return;
            }

            const catalog = JSON.parse(dataEl.textContent);
            const normalize = function (value) {
                return (value || '').toString().toLocaleLowerCase().trim();
            };

            function Combo(root) {
                this.root = root;
                this.input = root.querySelector('.combo-input');
                this.hidden = root.querySelector('input[type="hidden"]');
                this.list = root.querySelector('.combo-list');
                this.empty = root.querySelector('.combo-empty');
                this.toggle = root.querySelector('.combo-toggle');
                this.items = [];
                this.active = -1;
                this.selectedLabel = '';
                this.onSelect = null;
                this.onClear = null;
                this.bind();
            }

            Combo.prototype.bind = function () {
                const self = this;

                this.input.addEventListener('focus', function () { self.open(); });
                this.input.addEventListener('click', function () { self.open(); });

                this.input.addEventListener('input', function () {
                    if (self.hidden.value !== '') {
                        self.hidden.value = '';
                        self.selectedLabel = '';
                        self.root.classList.remove('has-value');

                        if (self.onClear) {
                            self.onClear();
                        }
                    }

                    self.filter(self.input.value);
                });

                this.input.addEventListener('keydown', function (event) {
                    self.keydown(event);
                });

                if (this.toggle) {
                    this.toggle.addEventListener('click', function () {
                        self.input.focus();
                        self.open();
                    });
                }

                document.addEventListener('click', function (event) {
                    if (! self.root.contains(event.target)) {
                        self.close();
                    }
                });
            };

            Combo.prototype.setItems = function (items, selected) {
                const self = this;

                this.items = items || [];
                this.list.innerHTML = '';
                this.active = -1;

                const fragment = document.createDocumentFragment();

                this.items.forEach(function (item) {
                    const option = document.createElement('li');
                    option.className = 'combo-option';
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.dataset.value = item.id;
                    option.dataset.label = item.label;
                    option.dataset.search = normalize(item.search || item.label);
                    option.textContent = item.label;
                    option.addEventListener('click', function () {
                        self.choose(item);
                    });

                    item.el = option;
                    fragment.appendChild(option);
                });

                this.list.appendChild(fragment);

                if (selected) {
                    this.setValue(selected);
                } else {
                    this.clear(false);
                }

                this.filter('');
                this.close();
            };

            Combo.prototype.setValue = function (value) {
                const item = this.items.find(function (entry) {
                    return String(entry.id) === String(value);
                });

                if (! item) {
                    this.clear(false);
                    return;
                }

                this.hidden.value = String(item.id);
                this.input.value = item.label;
                this.selectedLabel = item.label;
                this.root.classList.add('has-value');
                this.input.setCustomValidity('');
            };

            Combo.prototype.choose = function (item) {
                this.hidden.value = String(item.id);
                this.input.value = item.label;
                this.selectedLabel = item.label;
                this.root.classList.add('has-value');
                this.input.setCustomValidity('');
                this.close();

                if (this.onSelect) {
                    this.onSelect(item);
                }
            };

            Combo.prototype.clear = function (notify) {
                this.hidden.value = '';
                this.input.value = '';
                this.selectedLabel = '';
                this.root.classList.remove('has-value');

                if (notify && this.onClear) {
                    this.onClear();
                }
            };

            Combo.prototype.visibleItems = function () {
                return this.items.filter(function (item) {
                    return ! item.el.hidden;
                });
            };

            Combo.prototype.filter = function (query) {
                const term = normalize(query);
                let visible = 0;

                this.items.forEach(function (item) {
                    const match = term === '' || item.el.dataset.search.includes(term);
                    item.el.hidden = ! match;
                    item.el.classList.remove('is-active');
                    item.el.setAttribute('aria-selected', 'false');

                    if (match) {
                        visible++;
                    }
                });

                this.active = -1;
                this.empty.hidden = visible !== 0;
                this.list.hidden = visible === 0;
                this.root.classList.add('is-open');
                this.input.setAttribute('aria-expanded', 'true');
            };

            Combo.prototype.open = function () {
                const query = this.selectedLabel && this.input.value === this.selectedLabel ? '' : this.input.value;

                this.filter(query);

                const selected = this.items.find(function (item) {
                    return ! item.el.hidden && item.label === this.selectedLabel;
                }.bind(this));

                if (selected) {
                    selected.el.classList.add('is-active');
                    this.active = this.visibleItems().indexOf(selected);
                    selected.el.scrollIntoView({ block: 'nearest' });
                }
            };

            Combo.prototype.close = function () {
                this.root.classList.remove('is-open');
                this.list.hidden = true;
                this.empty.hidden = true;
                this.input.setAttribute('aria-expanded', 'false');
                this.active = -1;
            };

            Combo.prototype.keydown = function (event) {
                const isOpen = this.root.classList.contains('is-open');

                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();

                    if (! isOpen) {
                        this.open();
                    }

                    const items = this.visibleItems();

                    if (! items.length) {
                        return;
                    }

                    if (event.key === 'ArrowDown') {
                        this.active = this.active < 0 ? 0 : (this.active + 1) % items.length;
                    } else {
                        this.active = this.active <= 0 ? items.length - 1 : this.active - 1;
                    }

                    items.forEach(function (item, index) {
                        item.el.classList.toggle('is-active', index === this.active);
                    }.bind(this));

                    items[this.active].el.scrollIntoView({ block: 'nearest' });

                    return;
                }

                if (event.key === 'Enter' && isOpen) {
                    const items = this.visibleItems();

                    if (this.active >= 0 && items[this.active]) {
                        event.preventDefault();
                        this.choose(items[this.active]);
                    }

                    return;
                }

                if (event.key === 'Escape') {
                    this.close();
                }
            };

            const brandCombo = new Combo(brandRoot);
            const modelCombo = new Combo(modelRoot);
            const modelPlaceholder = modelRoot.dataset.placeholder || '';
            const emptyPlaceholder = modelRoot.dataset.emptyPlaceholder || '';

            const refreshModels = function (brandId, selectedModel) {
                const models = brandId && catalog.models[String(brandId)] ? catalog.models[String(brandId)] : [];

                modelCombo.setItems(models, selectedModel);
                modelCombo.input.disabled = models.length === 0;
                modelCombo.input.placeholder = models.length ? modelPlaceholder : emptyPlaceholder;
                modelCombo.root.classList.toggle('is-disabled', models.length === 0);

                if (models.length === 0) {
                    modelCombo.close();
                }
            };

            brandCombo.onSelect = function (item) {
                refreshModels(item.id, null);
                modelCombo.input.focus();
            };

            brandCombo.onClear = function () {
                refreshModels(null, null);
            };

            brandCombo.setItems(catalog.brands, brandCombo.hidden.value);
            refreshModels(brandCombo.hidden.value, modelCombo.hidden.value);

            const form = brandRoot.closest('form');

            if (form) {
                form.addEventListener('submit', function (event) {
                    if (brandCombo.hidden.value === '') {
                        event.preventDefault();
                        brandCombo.input.setCustomValidity(brandRoot.dataset.requiredMessage || 'Required');
                        brandCombo.input.reportValidity();
                        brandCombo.input.focus();
                    } else {
                        brandCombo.input.setCustomValidity('');
                    }
                });

                brandCombo.input.addEventListener('input', function () {
                    brandCombo.input.setCustomValidity('');
                });
            }

            const plateInput = document.getElementById('car-license-plate');
            const plateButton = document.getElementById('car-plate-lookup-btn');
            const plateResult = document.getElementById('car-plate-lookup-result');

            if (form && plateInput && plateButton && plateResult) {
                const endpoint = plateButton.dataset.endpoint || '';
                const defaultLabel = plateButton.textContent;
                const loadingLabel = plateButton.dataset.loadingLabel || defaultLabel;
                const networkError = @json(__('ui.admin.car_lookup.network_error'));
                const loadingMessage = @json(__('ui.admin.form.lookup_loading'));

                const setFieldValue = function (name, value) {
                    if (value === null || value === undefined || value === '') {
                        return;
                    }

                    const field = form.querySelector('[name="' + name + '"]');

                    if (! field) {
                        return;
                    }

                    field.value = value;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                };

                const showResult = function (type, message, warnings) {
                    plateResult.hidden = false;
                    plateResult.className = 'lookup-result' + (type ? ' ' + type : '');
                    plateResult.textContent = '';

                    const text = document.createElement('div');
                    text.textContent = message;
                    plateResult.appendChild(text);

                    if (warnings && warnings.length) {
                        const list = document.createElement('ul');
                        warnings.forEach(function (warning) {
                            const item = document.createElement('li');
                            item.textContent = warning;
                            list.appendChild(item);
                        });
                        plateResult.appendChild(list);
                    }
                };

                const lookupPlate = async function () {
                    plateButton.disabled = true;
                    plateButton.textContent = loadingLabel;
                    showResult('loading', loadingMessage, []);

                    try {
                        const response = await fetch(endpoint, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': @json(csrf_token()),
                            },
                            body: JSON.stringify({ plate: plateInput.value.trim() }),
                        });
                        const payload = await response.json().catch(function () { return {}; });

                        if (! response.ok) {
                            showResult('missing', payload.message || networkError, []);
                            return;
                        }

                        const fields = payload.fields || {};

                        if (fields.brand_id) {
                            brandCombo.setValue(fields.brand_id);
                            refreshModels(fields.brand_id, fields.car_model_id || null);
                        } else {
                            brandCombo.clear(false);
                            refreshModels(null, null);
                        }

                        setFieldValue('title', fields.title);
                        setFieldValue('year', fields.year);
                        setFieldValue('color', fields.color);
                        setFieldValue('engine', fields.engine);
                        setFieldValue('horsepower', fields.horsepower);
                        setFieldValue('mileage', fields.mileage);
                        setFieldValue('previous_owners', fields.previous_owners);

                        if (fields.fuel_type) {
                            setFieldValue('fuel_type', fields.fuel_type);
                        }

                        showResult('found', payload.message || '', payload.warnings || []);
                    } catch (error) {
                        showResult('missing', networkError, []);
                    } finally {
                        plateButton.disabled = false;
                        plateButton.textContent = defaultLabel;
                    }
                };

                plateButton.addEventListener('click', lookupPlate);
                plateInput.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        lookupPlate();
                    }
                });
            }
        })();
    </script>

    <script>
        (function () {
            const format = function (value, integersOnly) {
                const digits = (value || '').toString()
                    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                    .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                    .replace(integersOnly ? /[^\d]/g : /[^\d.]/g, '');

                if (! digits) {
                    return '';
                }

                const parts = digits.split('.');
                const whole = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                const decimals = parts.slice(1).join('').slice(0, 2);

                return parts.length > 1 ? whole + '.' + decimals : whole;
            };

            document.querySelectorAll('[data-money], [data-integer]').forEach(function (input) {
                input.value = format(input.value, input.hasAttribute('data-integer'));
                input.addEventListener('input', function () {
                    input.value = format(input.value, input.hasAttribute('data-integer'));
                });
            });
        })();
    </script>

    <script>
        (function () {
            const statusSelect = document.querySelector('.panel select[name="status"]');
            const oldStatus = @json($car->status);

            if (! statusSelect || oldStatus !== 'sold') {
                return;
            }

            statusSelect.closest('form').addEventListener('submit', function (event) {
                if (statusSelect.value === 'available' && ! window.confirm(@json(__('ui.admin.form.confirm_return_to_stock')))) {
                    event.preventDefault();
                }
            });
        })();
    </script>
@endpush
