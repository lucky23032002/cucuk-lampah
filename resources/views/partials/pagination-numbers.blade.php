@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-stone-500">
            Menampilkan <b class="text-stone-800">{{ $paginator->firstItem() }}</b>–<b class="text-stone-800">{{ $paginator->lastItem() }}</b>
            dari <b class="text-stone-800">{{ $paginator->total() }}</b> data
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-stone-200 bg-stone-100 px-2 text-xs font-semibold text-stone-400 cursor-not-allowed" aria-disabled="true" aria-label="Sebelumnya">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-stone-200 bg-white px-2 text-xs font-semibold text-stone-700 transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800" aria-label="Sebelumnya">&lsaquo;</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex h-8 min-w-8 items-center justify-center px-1.5 text-xs font-semibold text-stone-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-amber-600 bg-amber-600 px-2.5 text-xs font-bold text-white shadow-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-stone-200 bg-white px-2.5 text-xs font-semibold text-stone-700 transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-stone-200 bg-white px-2 text-xs font-semibold text-stone-700 transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-800" aria-label="Berikutnya">&rsaquo;</a>
            @else
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-stone-200 bg-stone-100 px-2 text-xs font-semibold text-stone-400 cursor-not-allowed" aria-disabled="true" aria-label="Berikutnya">&rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
