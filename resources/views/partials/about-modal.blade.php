<dialog class="about-modal" id="about-modal" aria-labelledby="about-modal-title">
    <div class="about-modal-inner">
        <button type="button" class="about-modal-close" data-about-close aria-label="{{ __('ui.common.close') }}" title="{{ __('ui.common.close') }}">&times;</button>
        <span class="section-kicker">{{ __('ui.home.about_kicker') }}</span>
        <h2 id="about-modal-title">{{ __('ui.home.about_title') }}</h2>
        <p>{{ __('ui.home.about_text', ['city' => showroom_city_name()]) }}</p>
    </div>
</dialog>

@push('scripts')
    <script>
        (function () {
            const modal = document.getElementById('about-modal');

            if (! modal) {
                return;
            }

            document.querySelectorAll('[data-about-open]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();

                    if (typeof modal.showModal === 'function') {
                        modal.showModal();
                    }
                });
            });

            modal.querySelectorAll('[data-about-close]').forEach(function (button) {
                button.addEventListener('click', function () {
                    modal.close();
                });
            });

            // Clicking the dimmed backdrop closes the dialog.
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.close();
                }
            });
        })();
    </script>
@endpush
