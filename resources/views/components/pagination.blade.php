@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm" aria-label="Pagination">
        <p class="text-slate-500">Showing <span class="font-semibold text-slate-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> of <span class="font-semibold text-slate-700">{{ $paginator->total() }}</span></p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn btn-sm btn-secondary opacity-40">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-sm btn-secondary" rel="prev">Previous</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-slate-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="btn btn-sm btn-dark" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn btn-sm btn-secondary hidden sm:inline-flex">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-sm btn-secondary" rel="next">Next</a>
            @else
                <span class="btn btn-sm btn-secondary opacity-40">Next</span>
            @endif
        </div>
    </nav>
@endif
