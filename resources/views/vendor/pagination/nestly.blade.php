@if ($paginator->hasPages())
    <nav class="nestly-pagination" role="navigation" aria-label="Paginacja" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px">
        @if ($paginator->onFirstPage())
            <span class="ghost-button small" aria-disabled="true">Poprzednia</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="ghost-button small" rel="prev">Poprzednia</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="ghost-button small" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="primary-button small" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="ghost-button small">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="ghost-button small" rel="next">Następna</a>
        @else
            <span class="ghost-button small" aria-disabled="true">Następna</span>
        @endif
    </nav>
@endif
