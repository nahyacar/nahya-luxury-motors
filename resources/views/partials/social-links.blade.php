@php($links = social_links())

@if ($links !== [])
    <nav class="social-links {{ $class ?? '' }}" aria-label="{{ __('ui.social.heading') }}">
        @foreach ($links as $network => $url)
            <a href="{{ $url }}"
               class="social-link"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="{{ __('ui.social.'.$network) }}"
               title="{{ __('ui.social.'.$network) }}">
                @include('partials.social-icon', ['network' => $network])
            </a>
        @endforeach
    </nav>
@endif
