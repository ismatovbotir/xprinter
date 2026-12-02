{{-- Simple (prev/next) variant of xp.blade.php --}}
@if ($paginator->hasPages())
<nav class="pg" role="navigation" aria-label="{{ __('pagination.label') }}">
    <ul class="pg-list">
        <li>
            @if ($paginator->onFirstPage())
                <span class="pg-link pg-wide is-disabled" aria-disabled="true">‹ {{ __('pagination.previous') }}</span>
            @else
                <a class="pg-link pg-wide" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ {{ __('pagination.previous') }}</a>
            @endif
        </li>
        <li>
            @if ($paginator->hasMorePages())
                <a class="pg-link pg-wide" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('pagination.next') }} ›</a>
            @else
                <span class="pg-link pg-wide is-disabled" aria-disabled="true">{{ __('pagination.next') }} ›</span>
            @endif
        </li>
    </ul>
</nav>
@endif
