<div>
@if($open)
<div wire:keydown.escape.window="close"
     style="position:fixed;inset:0;z-index:1000;background:rgba(10,27,61,0.45);display:flex;align-items:center;justify-content:center;padding:24px">
    <div role="dialog" aria-modal="true" aria-labelledby="img-lib-title"
         style="background:#fff;border-radius:16px;width:min(1100px,100%);max-height:calc(100vh - 48px);display:flex;flex-direction:column;box-shadow:0 24px 60px rgba(0,40,120,0.25)">

        {{-- Header --}}
        <div style="display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid var(--line)">
            <div id="img-lib-title" style="font-weight:700;font-size:16px;color:var(--ink)">Serverdagi rasmlar</div>
            <div style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--muted)">{{ $total }} ta</div>
            <button type="button" wire:click="close" aria-label="Yopish"
                    style="margin-left:auto;width:32px;height:32px;border-radius:8px;border:1px solid var(--line);background:#fff;cursor:pointer;font-size:18px;line-height:1;color:var(--muted)">×</button>
        </div>

        {{-- Toolbar --}}
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--line)">
            <input type="search" wire:model.live.debounce.300ms="search" class="form-input" style="margin:0;max-width:280px"
                   placeholder="Model yoki fayl nomi…" aria-label="Qidirish">
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;cursor:pointer">
                <input type="checkbox" wire:model.live="unusedOnly"> Faqat ishlatilmaganlar
            </label>
            <label class="btn btn-primary" style="margin-left:auto;cursor:pointer">
                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Serverga yuklash
                <input type="file" wire:model="uploads" accept="image/*" multiple style="display:none">
            </label>
        </div>
        <div wire:loading wire:target="uploads" style="padding:8px 20px;font-size:13px;color:var(--blue)">Yuklanmoqda...</div>
        @error('uploads.*')<div style="padding:8px 20px;font-size:13px;color:var(--red)">{{ $message }}</div>@enderror

        {{-- Grid --}}
        <div style="flex:1;overflow:auto;padding:16px 20px">
            @if($images->isEmpty())
                <div style="padding:40px;text-align:center;color:var(--muted);font-size:13px">Rasm topilmadi</div>
            @else
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px">
                @foreach($images as $img)
                    @php
                        $taken  = in_array($img['path'], $exclude, true);
                        $picked = in_array($img['path'], $selected, true);
                    @endphp
                    <div wire:key="img-{{ $img['path'] }}" class="relative">
                        <button type="button" wire:click="toggle(@js($img['path']))" @disabled($taken)
                                aria-pressed="{{ $picked ? 'true' : 'false' }}" title="{{ basename($img['path']) }}"
                                class="flex w-full flex-col gap-1.5 rounded-xl border bg-surface p-1.5 text-left {{ $taken ? 'cursor-default opacity-45' : 'cursor-pointer' }} {{ $picked ? 'border-blue shadow-btn ring-1 ring-blue' : 'border-line' }}">
                            <img src="{{ $img['url'] }}" alt="" loading="lazy" class="aspect-square w-full rounded-lg object-contain">
                            <span class="w-full truncate font-mono text-[10px] {{ empty($img['models']) ? 'text-faint' : 'text-muted' }}">
                                {{ $taken ? 'Bu mahsulotda' : (empty($img['models']) ? 'ishlatilmagan' : implode(', ', $img['models'])) }}
                            </span>
                        </button>
                        @if($picked)
                        <span class="pointer-events-none absolute left-2.5 top-2.5 flex size-[22px] items-center justify-center rounded-full bg-blue text-[13px] text-white">✓</span>
                        @endif
                        @unless($taken)
                        <button type="button" wire:click="askDelete(@js($img['path']))" title="O'chirish" aria-label="{{ basename($img['path']) }} rasmini o'chirish"
                                class="absolute right-2.5 top-2.5 flex size-7 cursor-pointer items-center justify-center rounded-lg border border-line bg-surface text-red hover:border-red">
                            <svg viewBox="0 0 24 24" class="size-4 fill-none stroke-current stroke-2" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                        </button>
                        @endunless
                    </div>
                @endforeach
            </div>
            @if($total > $images->count())
                <div style="text-align:center;margin-top:16px">
                    <button type="button" wire:click="loadMore" class="btn btn-ghost">Ko'proq ko'rsatish ({{ $total - $images->count() }})</button>
                </div>
            @endif
            @endif
        </div>

        @if($notice)
        <div role="status" class="border-t border-line bg-bg-blue px-5 py-2.5 text-[13px] font-semibold text-ink">{{ $notice }}</div>
        @endif

        {{-- Footer --}}
        @if($deleting)
        <div role="alertdialog" aria-labelledby="img-del-title" class="flex flex-wrap items-center gap-3 border-t border-line px-5 py-3.5">
            <div class="min-w-0 flex-1 basis-72 text-[13px] text-ink">
                <div id="img-del-title" class="font-bold">{{ count($deleting) }} ta rasm serverdan butunlay o'chirilsinmi? Qaytarib bo'lmaydi.</div>
                @if($deletingModels->isNotEmpty())
                <div class="mt-1 text-red">Bu rasmlar {{ $deletingModels->count() }} ta mahsulotda ishlatilgan va ulardan ham olib tashlanadi: {{ $deletingModels->take(8)->implode(', ') }}@if($deletingModels->count() > 8) va yana {{ $deletingModels->count() - 8 }} ta @endif</div>
                @endif
            </div>
            <button type="button" wire:click="cancelDelete" class="btn btn-ghost">Bekor qilish</button>
            <button type="button" wire:click="deleteConfirmed" wire:loading.attr="disabled" class="btn bg-red! text-white!">Ha, o'chirish</button>
        </div>
        @else
        <div class="flex flex-wrap items-center gap-3 border-t border-line px-5 py-3.5">
            <div class="text-[13px] text-muted">Tanlangan: <strong class="text-ink">{{ count($selected) }}</strong></div>
            <button type="button" wire:click="selectShown" class="cursor-pointer border-0 bg-transparent p-0 text-[13px] font-semibold text-blue">Ko'rsatilganlarni tanlash</button>
            @if($selected)
            <button type="button" wire:click="clearSelection" class="cursor-pointer border-0 bg-transparent p-0 text-[13px] font-semibold text-blue">Tanlovni bekor qilish</button>
            <button type="button" wire:click="askDelete" class="btn btn-ghost text-red!">Tanlanganlarni o'chirish</button>
            @endif
            <button type="button" wire:click="close" class="btn btn-ghost ml-auto">Yopish</button>
            <button type="button" wire:click="confirm" class="btn btn-primary" @disabled(empty($selected))>Mahsulotga qo'shish</button>
        </div>
        @endif
    </div>
</div>
@endif
</div>
