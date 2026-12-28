{{-- Adds a printer to the comparison (resources/js/compare.js). $product with category.parent; $class. Not for spare parts. --}}
@unless($product->isPart() || ! $product->is_published)
<button type="button" aria-pressed="false" data-compare="{{ $product->slug }}" data-group="{{ \App\Services\ProductCompare::rootOf($product)->slug }}"
        aria-label="{{ __('compare.button') }}: {{ $product->model_number }}"
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-solid border-line-hi bg-surface font-sans font-semibold text-ink-soft hover:border-blue hover:text-blue aria-pressed:border-blue aria-pressed:bg-blue aria-pressed:text-white {{ $class }}">
  <svg viewBox="0 0 24 24" class="size-4 shrink-0 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v16M7 20h10M4 7h16M7 7l-3 7h6zM17 7l-3 7h6z"/></svg>
  {{ __('compare.button') }}
</button>
@endunless
