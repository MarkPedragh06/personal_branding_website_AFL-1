@if ($paginator->hasPages())
    <nav
        role="navigation"
        aria-label="Pagination Navigation"
        class="flex flex-col gap-4 rounded-xl border border-sage-deep bg-paper p-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-sm text-muted">
            Showing
            <span class="font-semibold text-forest-dark">{{ $paginator->firstItem() }}</span>
            to
            <span class="font-semibold text-forest-dark">{{ $paginator->lastItem() }}</span>
            of
            <span class="font-semibold text-forest-dark">{{ $paginator->total() }}</span>
            results
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="cursor-not-allowed rounded-md border border-sage-deep px-3 py-2 text-sm text-muted">
                    Previous
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="rounded-md border border-sage-deep bg-paper px-3 py-2 text-sm font-medium text-forest hover:bg-sage"
                >
                    Previous
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="px-2 py-2 text-sm text-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span
                                aria-current="page"
                                class="inline-flex min-w-10 items-center justify-center rounded-md border border-forest-dark bg-forest-dark px-3 py-2 text-sm font-semibold text-cream"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $url }}"
                                class="inline-flex min-w-10 items-center justify-center rounded-md border border-sage-deep bg-paper px-3 py-2 text-sm font-medium text-forest hover:bg-sage"
                                aria-label="Go to page {{ $page }}"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="rounded-md border border-sage-deep bg-paper px-3 py-2 text-sm font-medium text-forest hover:bg-sage"
                >
                    Next
                </a>
            @else
                <span aria-disabled="true" class="cursor-not-allowed rounded-md border border-sage-deep px-3 py-2 text-sm text-muted">
                    Next
                </span>
            @endif
        </div>
    </nav>
@endif
