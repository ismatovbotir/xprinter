{{-- Site pagination (default for every ->links()). Styled by .pg in public.css and admin.css — no Tailwind needed. --}}
@if ($paginator->hasPages())
<nav class="pg" role="navigation" aria-label="{{ __('pagination.label') }}">
    <p class="pg-info">
        {{ __('pagination.showing', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
    </p>
    <ul class="pg-list">
        <li>
            @if ($paginator->onFirstPage())
                <span class="pg-link pg-arrow is-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">‹</span>
            @else
                <a class="pg-link pg-arrow" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}">‹</a>
            @endif
        </li>

        @foreach ($elements as $element)
            @if (is_string($element))
                <li><span class="pg-link pg-gap" aria-hidden="true">…</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <li class="{{ abs($page - $paginator->currentPage()) > 1 && $page !== 1 && $page !== $paginator->lastPage() ? 'pg-far' : '' }}">
                        @if ($page == $paginator->currentPage())
                            <span class="pg-link is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="pg-link" href="{{ $url }}" aria-label="{{ __('pagination.page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    </li>
                @endforeach
            @endif
        @endforeach

        <li>
            @if ($paginator->hasMorePages())
                <a class="pg-link pg-arrow" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}">›</a>
            @else
                <span class="pg-link pg-arrow is-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">›</span>
            @endif
        </li>
    </ul>
</nav>
@endif
