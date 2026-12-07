@if ($paginator->hasPages())
    <nav class="pagination">
        @if ($paginator->onFirstPage())
            <span>{{ __('ui.common.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}">{{ __('ui.common.previous') }}</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span>{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="current">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}">{{ __('ui.common.next') }}</a>
        @else
            <span>{{ __('ui.common.next') }}</span>
        @endif
    </nav>
@endif
