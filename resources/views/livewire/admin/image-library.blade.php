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
                    <button type="button" wire:key="img-{{ $img['path'] }}" wire:click="toggle(@js($img['path']))" @disabled($taken)
                            aria-pressed="{{ $picked ? 'true' : 'false' }}"
                            title="{{ basename($img['path']) }}"
                            style="position:relative;display:flex;flex-direction:column;gap:6px;padding:6px;background:#fff;text-align:left;border-radius:12px;cursor:{{ $taken ? 'default' : 'pointer' }};opacity:{{ $taken ? '0.45' : '1' }};border:{{ $picked ? '2px solid var(--blue)' : '1px solid var(--line)' }};box-shadow:{{ $picked ? '0 6px 20px rgba(0,102,255,0.2)' : 'none' }}">
                        <img src="{{ $img['url'] }}" alt="" loading="lazy" style="width:100%;aspect-ratio:1;object-fit:contain;border-radius:8px;background:var(--bg-soft)">
                        <span style="font-family:'JetBrains Mono',monospace;font-size:10px;color:{{ empty($img['models']) ? 'var(--faint)' : 'var(--muted)' }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                            {{ $taken ? 'Bu mahsulotda' : (empty($img['models']) ? 'ishlatilmagan' : implode(', ', $img['models'])) }}
                        </span>
                        @if($picked)
                            <span style="position:absolute;top:10px;right:10px;width:22px;height:22px;border-radius:50%;background:var(--blue);color:#fff;font-size:13px;display:flex;align-items:center;justify-content:center">✓</span>
                        @endif
                    </button>
                @endforeach
            </div>
            @if($total > $images->count())
                <div style="text-align:center;margin-top:16px">
                    <button type="button" wire:click="loadMore" class="btn btn-ghost">Ko'proq ko'rsatish ({{ $total - $images->count() }})</button>
                </div>
            @endif
            @endif
        </div>

        {{-- Footer --}}
        <div style="display:flex;align-items:center;gap:12px;padding:14px 20px;border-top:1px solid var(--line)">
            <div style="font-size:13px;color:var(--muted)">Tanlangan: <strong style="color:var(--ink)">{{ count($selected) }}</strong></div>
            <button type="button" wire:click="close" class="btn btn-ghost" style="margin-left:auto">Bekor qilish</button>
            <button type="button" wire:click="confirm" class="btn btn-primary" @disabled(empty($selected))>Tanlash</button>
        </div>
    </div>
</div>
@endif
</div>
