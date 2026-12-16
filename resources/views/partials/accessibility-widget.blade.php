<div class="a11y-widget" data-a11y-widget>
    <button type="button" class="floating-fab a11y-fab" data-a11y-toggle
            aria-controls="a11y-panel" aria-expanded="false"
            aria-label="{{ __('ui.a11y.open') }}" title="{{ __('ui.a11y.open') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="4.5" r="2"/>
            <path d="M5 8.5h14M12 8.5v5M12 13.5l4.5 7M12 13.5 7.5 20.5"/>
            <path d="M8.5 11.5a5 5 0 0 0 7 0"/>
        </svg>
    </button>

    <div class="a11y-panel" id="a11y-panel" role="dialog" aria-labelledby="a11y-panel-title" hidden>
        <div class="a11y-panel-head">
            <h2 id="a11y-panel-title">{{ __('ui.a11y.title') }}</h2>
            <button type="button" class="a11y-panel-close" data-a11y-close aria-label="{{ __('ui.a11y.close') }}" title="{{ __('ui.a11y.close') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <p class="a11y-size-label">{{ __('ui.a11y.text_size') }}: <span data-a11y-size>100%</span></p>

        <div class="a11y-grid">
            <button type="button" class="a11y-option" data-a11y-action="increase" aria-label="{{ __('ui.a11y.increase') }}">A+</button>
            <button type="button" class="a11y-option" data-a11y-action="decrease" aria-label="{{ __('ui.a11y.decrease') }}">A-</button>
            <button type="button" class="a11y-option" data-a11y-flag="contrast" aria-pressed="false">{{ __('ui.a11y.contrast') }}</button>
            <button type="button" class="a11y-option" data-a11y-flag="grayscale" aria-pressed="false">{{ __('ui.a11y.grayscale') }}</button>
            <button type="button" class="a11y-option" data-a11y-flag="links" aria-pressed="false">{{ __('ui.a11y.links') }}</button>
            <button type="button" class="a11y-option" data-a11y-flag="readable" aria-pressed="false">{{ __('ui.a11y.readable') }}</button>
            <button type="button" class="a11y-option" data-a11y-flag="no_motion" aria-pressed="false">{{ __('ui.a11y.no_motion') }}</button>
            <button type="button" class="a11y-option" data-a11y-flag="big_cursor" aria-pressed="false">{{ __('ui.a11y.big_cursor') }}</button>
        </div>

        <div class="a11y-panel-foot">
            <button type="button" class="a11y-reset" data-a11y-reset>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7"/><path d="M4 4v5h5"/></svg>
                {{ __('ui.a11y.reset') }}
            </button>
            <a href="{{ route('accessibility') }}" class="a11y-statement-link">{{ __('ui.a11y.statement') }}</a>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const widget = document.querySelector('[data-a11y-widget]');

            if (!widget) {
                return;
            }

            const root = document.documentElement;
            const storageKey = 'luxury-showroom-a11y';
            const panel = widget.querySelector('#a11y-panel');
            const toggle = widget.querySelector('[data-a11y-toggle]');
            const closeButton = widget.querySelector('[data-a11y-close]');
            const sizeLabel = widget.querySelector('[data-a11y-size]');
            const flagButtons = Array.from(widget.querySelectorAll('[data-a11y-flag]'));

            const classMap = {
                contrast: 'a11y-contrast',
                grayscale: 'a11y-grayscale',
                readable: 'a11y-readable',
                links: 'a11y-links',
                no_motion: 'a11y-no-motion',
                big_cursor: 'a11y-big-cursor',
            };

            const defaults = {
                font: 100,
                contrast: false,
                grayscale: false,
                readable: false,
                links: false,
                no_motion: false,
                big_cursor: false,
            };

            let state = Object.assign({}, defaults);

            try {
                const saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
                state = Object.assign(state, saved);
                state.font = Math.min(150, Math.max(80, parseInt(state.font, 10) || 100));
            } catch (e) {
                // Ignore unavailable storage.
            }

            function save() {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(state));
                } catch (e) {
                    // Ignore storage failures; the current page still updates.
                }
            }

            function apply() {
                root.style.setProperty('--a11y-font-scale', String(state.font / 100));

                if (state.font !== 100) {
                    root.setAttribute('data-a11y-font', '1');
                } else {
                    root.removeAttribute('data-a11y-font');
                }

                Object.keys(classMap).forEach(function (key) {
                    root.classList.toggle(classMap[key], Boolean(state[key]));
                });

                flagButtons.forEach(function (button) {
                    const key = button.dataset.a11yFlag;
                    button.setAttribute('aria-pressed', state[key] ? 'true' : 'false');
                    button.classList.toggle('is-active', Boolean(state[key]));
                });

                sizeLabel.textContent = state.font + '%';
                save();
            }

            function openPanel() {
                panel.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
            }

            function closePanel() {
                panel.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }

            toggle.addEventListener('click', function () {
                if (panel.hidden) {
                    openPanel();
                } else {
                    closePanel();
                }
            });

            if (closeButton) {
                closeButton.addEventListener('click', closePanel);
            }

            widget.querySelectorAll('[data-a11y-action]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const action = button.dataset.a11yAction;

                    if (action === 'increase') {
                        state.font = Math.min(150, state.font + 10);
                    } else {
                        state.font = Math.max(80, state.font - 10);
                    }

                    apply();
                });
            });

            flagButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    const key = button.dataset.a11yFlag;
                    state[key] = !state[key];
                    apply();
                });
            });

            widget.querySelector('[data-a11y-reset]').addEventListener('click', function () {
                state = Object.assign({}, defaults);
                apply();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !panel.hidden) {
                    closePanel();
                }
            });

            apply();
        })();
    </script>
@endpush
