{{-- Printers a part fits (or, with $field = 'parts', the parts of a printer), grouped by catalog section.
     $field: public array of the Livewire component, "fits" by default.
     $groups: Product::printerGroups(); $t: texts search / chosen / all / none. --}}
@php $field ??= 'fits'; @endphp
<div wire:key="{{ $field }}" class="flex flex-col gap-3" x-data="{
    q: '', fits: $wire.entangle('{{ $field }}'),
    seen(m) { return m.includes(this.q.trim().toLowerCase()) },
    open(list) { return list.some((p) => this.seen(p[1])) },
    toggle(list) {
        const ids = list.filter((p) => this.seen(p[1])).map((p) => p[0]);
        const rest = this.fits.map(String).filter((id) => ! ids.includes(id));
        this.fits = ids.every((id) => this.fits.map(String).includes(id)) ? rest : [...rest, ...ids];
    },
}">
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" x-model="q" x-on:keydown.enter.prevent class="form-input min-w-0 flex-1" placeholder="{{ $t['search'] }}" aria-label="{{ $t['search'] }}">
        <span class="text-[13px] text-muted">{{ $t['chosen'] }}: <b class="text-ink" x-text="fits.length"></b></span>
    </div>
    <div class="flex max-h-96 flex-col gap-4 overflow-y-auto rounded-xl border border-line p-4">
        @foreach($groups as $group => $printers)
        @php $list = $printers->map(fn ($model, $id) => [(string) $id, mb_strtolower($model)])->values(); @endphp
        <fieldset class="m-0 border-0 p-0" x-data="{ list: {{ Js::from($list) }} }" x-show="open(list)" wire:key="{{ $field }}-group-{{ $loop->index }}">
            <legend class="mb-2 flex w-full items-center justify-between gap-3 p-0 text-[13px] font-bold text-ink">
                {{ $group }}
                <button type="button" x-on:click="toggle(list)" class="cursor-pointer border-0 bg-transparent p-0 font-sans text-xs font-semibold text-blue">{{ $t['all'] }}</button>
            </legend>
            <div class="grid grid-cols-2 gap-x-4 gap-y-2 lg:grid-cols-3">
                @foreach($printers as $id => $model)
                <label x-show="seen(@js(mb_strtolower($model)))" class="flex cursor-pointer items-center gap-2 text-[13px] text-ink-soft" wire:key="{{ $field }}-{{ $id }}">
                    <input type="checkbox" value="{{ $id }}" x-model="fits" class="size-4 shrink-0 accent-blue"> {{ $model }}
                </label>
                @endforeach
            </div>
        </fieldset>
        @endforeach
    </div>
</div>
