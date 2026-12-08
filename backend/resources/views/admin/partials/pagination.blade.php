@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        <small>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</small>
        <div class="pages">
            @if ($paginator->onFirstPage())
                <span class="page disabled" aria-disabled="true">‹ Prev</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Prev</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page disabled">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a>
            @else
                <span class="page disabled" aria-disabled="true">Next ›</span>
            @endif
        </div>
    </nav>
@endif
