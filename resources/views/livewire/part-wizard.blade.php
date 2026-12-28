@php $locale = app()->getLocale(); $last = $this->lastStep(); @endphp
<div class="max-w-4xl">
    <ol class="m-0 mb-5 grid list-none gap-2 p-0 {{ $last === 4 ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3' }}">
        @foreach(array_slice(['section', 'part', 'printers', 'price'], 0, $last) as $i => $text)
        <li>
            <button type="button" wire:click="back({{ $i + 1 }})" @disabled($i + 1 >= $step) @if($i + 1 === $step) aria-current="step" @endif
                class="w-full cursor-pointer rounded-xl border border-line bg-surface px-4 py-3 text-left font-sans text-[13px] font-bold text-muted disabled:cursor-default aria-[current=step]:border-blue aria-[current=step]:bg-bg-blue aria-[current=step]:text-blue-deep">
                {{ $i + 1 }}. {{ __("part_flow.{$text}") }}
            </button>
        </li>
        @endforeach
    </ol>

    @if($errors->any())
    <div class="alert alert-danger mb-4" role="alert">@foreach(array_unique($errors->all()) as $message)<div>{{ $message }}</div>@endforeach</div>
    @endif

    @if($step === 1)
    <div wire:key="s1" class="flex flex-col gap-5">
        @foreach($this->sections as $root)
        <div>
            <div class="mb-2 text-[13px] font-bold text-muted">{{ $root->name($locale) }}</div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($root->children->isEmpty() ? [$root] : $root->children as $section)
                <button type="button" wire:click="choose({{ $section->id }})" class="cursor-pointer rounded-2xl border border-line bg-surface p-4 text-left font-sans text-[15px] font-semibold text-ink transition hover:border-blue hover:bg-bg-blue">{{ $section->name($locale) }}</button>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @else
    <form wire:key="s{{ $step }}" wire:submit="{{ $step === $last ? 'save' : 'next' }}" class="card flex flex-col gap-5 p-6">
        @if($step === 2)
            @if($this->existing->isNotEmpty())
            <div class="rounded-xl bg-bg-blue p-4 text-[13px] text-ink-soft">
                <b class="text-ink">{{ __('part_flow.already') }}</b>
                <ul class="m-0 mt-2 list-none p-0">
                    @foreach($this->existing as $part)
                    <li class="py-0.5">{{ $part->translations->firstWhere('lang', $locale)?->name ?? $part->model_number }} ({{ $part->model_number }})
                        @unless(auth()->user()->isProducer())<a href="{{ route('marketplace.assortiment.create', ['product' => $part->id]) }}" class="font-semibold text-blue">{{ __('part_flow.add_price') }}</a>@endunless</li>
                    @endforeach
                </ul>
            </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="form-group">
                    <label class="form-label" for="part-name">{{ __('part_flow.name') }} *</label>
                    <input id="part-name" type="text" wire:model="name" class="form-input" maxlength="255" placeholder="{{ __('part_flow.name_ph') }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="part-article">{{ __('part_flow.article') }}</label>
                    <input id="part-article" type="text" wire:model="article" class="form-input" maxlength="100">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="part-photo">{{ __('part_flow.photo') }} *</label>
                <input id="part-photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="form-input">
                <div wire:loading wire:target="photo" class="form-hint">{{ __('part_flow.loading') }}</div>
                @if($photo && ! $errors->has('photo') && $photo->isPreviewable())<img src="{{ $photo->temporaryUrl() }}" alt="" class="mt-3 size-32 rounded-xl border border-line object-contain">@endif
            </div>
            <div class="form-group">
                <label class="form-label" for="part-note">{{ __('part_flow.note') }}</label>
                <textarea id="part-note" wire:model="note" rows="3" class="form-input" maxlength="2000"></textarea>
            </div>
        @elseif($step === 3)
            <p class="m-0 text-sm text-ink-soft">{{ __('part_flow.printers_hint') }}</p>
            @include('parts._printer-picker', ['groups' => $this->printerGroups, 't' => ['search' => __('part_flow.search'), 'chosen' => __('part_flow.chosen'), 'all' => __('part_flow.whole_group')]])
            @if($last === 3 && ! auth()->user()->isProducer())<p class="m-0 text-[13px] text-muted">{{ __('part_flow.price_later') }}</p>@endif
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="form-group">
                    <label class="form-label" for="part-currency">{{ __('cabinet.currency') }}</label>
                    <select id="part-currency" wire:model="currency" class="form-input"><option value="uzs">{{ __('cabinet.uzs') }}</option><option value="usd">{{ __('cabinet.usd') }}</option></select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="part-quantity">{{ __('cabinet.quantity') }}</label>
                    <input id="part-quantity" type="number" min="0" wire:model="quantity" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label" for="part-retail">{{ __('cabinet.price_retail') }} *</label>
                    <input id="part-retail" type="number" min="1" wire:model="retail" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label" for="part-partner">{{ __('cabinet.price_partner') }} *</label>
                    <input id="part-partner" type="number" min="1" wire:model="partner" class="form-input">
                </div>
            </div>
        @endif
        <div class="flex gap-3 border-t border-line pt-5">
            <button type="button" wire:click="back({{ $step - 1 }})" class="btn btn-ghost">{{ __('cabinet.back') }}</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __($step === $last ? 'part_flow.send' : 'part_flow.next') }}</button>
        </div>
    </form>
    @endif
</div>
