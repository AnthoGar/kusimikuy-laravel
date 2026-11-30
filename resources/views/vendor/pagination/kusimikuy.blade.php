@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Paginación">
        {{-- Anterior --}}
        @if ($paginator->onFirstPage())
            <span class="is-disabled" aria-disabled="true">← Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Anterior</a>
        @endif

        {{-- Números de página --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="is-disabled">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Siguiente --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente →</a>
        @else
            <span class="is-disabled" aria-disabled="true">Siguiente →</span>
        @endif
    </nav>
@endif
