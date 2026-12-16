<div class="advisor-widget" data-advisor>
    <button type="button" class="floating-fab advisor-fab" data-advisor-toggle
            aria-controls="advisor-panel" aria-expanded="false"
            aria-label="{{ __('ui.advisor.open') }}" title="{{ __('ui.advisor.open') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3Z"/>
            <path d="M18.5 14.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8.8-2.2Z"/>
            <path d="M5.5 15l.6 1.6 1.6.6-1.6.6-.6 1.6-.6-1.6-1.6-.6 1.6-.6.6-1.6Z"/>
        </svg>
    </button>

    <div class="advisor-panel" id="advisor-panel" role="dialog" aria-labelledby="advisor-title" hidden>
        <div class="advisor-head">
            <span class="advisor-avatar" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3Z"/>
                </svg>
            </span>
            <div class="advisor-head-text">
                <strong id="advisor-title">{{ __('ui.advisor.title') }}</strong>
                <span>{{ __('ui.advisor.subtitle') }}</span>
            </div>
            <button type="button" class="advisor-close" data-advisor-close aria-label="{{ __('ui.advisor.close') }}" title="{{ __('ui.advisor.close') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="advisor-messages" data-advisor-messages aria-live="polite">
            <div class="advisor-msg is-bot">{{ __('ui.advisor.greeting') }}</div>
        </div>

        <form class="advisor-form" data-advisor-form>
            <input type="text" class="input" data-advisor-input maxlength="1000" autocomplete="off"
                   placeholder="{{ __('ui.advisor.placeholder') }}" aria-label="{{ __('ui.advisor.placeholder') }}">
            <button type="submit" class="advisor-send" aria-label="{{ __('ui.advisor.send') }}" title="{{ __('ui.advisor.send') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12 20 4l-4 8 4 8-16-8Z"/><path d="M8 12h8"/></svg>
            </button>
        </form>

        <p class="advisor-disclaimer">{{ __('ui.advisor.disclaimer') }}</p>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const widget = document.querySelector('[data-advisor]');

            if (!widget) {
                return;
            }

            const panel = widget.querySelector('#advisor-panel');
            const toggle = widget.querySelector('[data-advisor-toggle]');
            const closeButton = widget.querySelector('[data-advisor-close]');
            const form = widget.querySelector('[data-advisor-form]');
            const input = widget.querySelector('[data-advisor-input]');
            const messages = widget.querySelector('[data-advisor-messages]');
            const endpoint = @json(route('advisor.chat'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const strings = {
                typing: @json(__('ui.advisor.typing')),
                error: @json(__('ui.advisor.error')),
            };

            function openPanel() {
                panel.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
                window.setTimeout(function () {
                    input.focus();
                }, 60);
            }

            function closePanel() {
                panel.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }

            function appendMessage(text, who) {
                const bubble = document.createElement('div');
                bubble.className = 'advisor-msg ' + (who === 'user' ? 'is-user' : 'is-bot');

                const parts = String(text).split(/(https?:\/\/[^\s]+)/g);

                parts.forEach(function (part) {
                    if (/^https?:\/\//.test(part)) {
                        const link = document.createElement('a');
                        link.href = part;
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.textContent = part;
                        bubble.appendChild(link);
                    } else if (part !== '') {
                        bubble.appendChild(document.createTextNode(part));
                    }
                });

                messages.appendChild(bubble);
                messages.scrollTop = messages.scrollHeight;

                return bubble;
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

            form.addEventListener('submit', function (event) {
                event.preventDefault();

                const text = input.value.trim();

                if (text === '') {
                    return;
                }

                appendMessage(text, 'user');
                input.value = '';
                input.disabled = true;

                const typing = appendMessage(strings.typing, 'bot');
                typing.classList.add('is-typing');

                fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ message: text }),
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Request failed');
                        }

                        return response.json();
                    })
                    .then(function (data) {
                        typing.remove();

                        if (data && typeof data.reply === 'string' && data.reply.trim() !== '') {
                            appendMessage(data.reply, 'bot');
                        } else {
                            appendMessage(strings.error, 'bot');
                        }
                    })
                    .catch(function () {
                        typing.remove();
                        appendMessage(strings.error, 'bot');
                    })
                    .finally(function () {
                        input.disabled = false;
                        input.focus();
                    });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !panel.hidden) {
                    closePanel();
                }
            });
        })();
    </script>
@endpush
