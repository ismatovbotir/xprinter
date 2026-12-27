{{-- Platform USD rate: button in the admin header and its window. --}}
@php
    $rateNow = \App\Services\Pricing::usdRate();
    $rateChecked = \App\Models\SiteSetting::current()->usd_rate_checked_at?->timezone(\App\Services\PageViews::TIMEZONE);
    $rateErrors = $errors->getBag('usdRate');
@endphp
<button type="button" data-rate-open title="Platforma kursini o'zgartirish"
        class="cursor-pointer whitespace-nowrap rounded-lg border border-line bg-white px-3 py-1.5 text-xs text-muted hover:border-blue">
    <span class="hidden md:inline">Platforma kursi:</span><span class="md:hidden">USD</span>
    <strong class="font-mono {{ $rateNow ? 'text-ink' : 'text-[#b42318]' }}">{{ $rateNow ? \App\Services\Pricing::format($rateNow) : 'belgilanmagan' }}</strong>
    @if($rateNow && $rateChecked)<span class="hidden lg:inline">({{ $rateChecked->format('d.m H:i') }})</span>@endif
</button>

<dialog id="usd-rate-dialog" aria-labelledby="usd-rate-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
    <form method="POST" action="{{ route('admin.usd-rate.update') }}" class="flex flex-col gap-4 p-6">
        @csrf
        @method('PUT')
        <h2 id="usd-rate-title" class="m-0 text-lg font-bold text-ink">Platforma dollar kursi</h2>
        <div class="form-group">
            <label class="form-label" for="usd-rate-input">1 USD necha so'm</label>
            <input id="usd-rate-input" name="usd_rate" type="text" inputmode="numeric" required autocomplete="off" class="form-input"
                   value="{{ $rateErrors->any() ? old('usd_rate') : $rateNow }}" placeholder="12850">
            @if($rateErrors->any())<div class="form-error">{{ $rateErrors->first('usd_rate') }}</div>@endif
        </div>
        <p class="m-0 text-xs text-muted">Saqlangach, dollardagi narxlar saytda darhol yangilanadi. O'z kursini kiritgan kompaniyalarga ta'sir qilmaydi.</p>
        @unless(auth()->user()->telegram_chat_id)
        <p class="m-0 text-xs text-muted">Bot har kuni 10:00 da kursni so'rashi uchun <a href="{{ route('profile.edit') }}" class="text-blue">profilingizda Telegramni ulang</a>.</p>
        @endunless
        <div class="flex justify-end gap-3">
            <button type="button" class="btn btn-ghost" data-rate-close>Bekor qilish</button>
            <button type="submit" class="btn btn-primary">Saqlash</button>
        </div>
    </form>
</dialog>
<script>
(function () {
    const dialog = document.getElementById('usd-rate-dialog');
    const open = () => { dialog.showModal(); document.getElementById('usd-rate-input').select(); };
    document.querySelector('[data-rate-open]').addEventListener('click', open);
    dialog.querySelector('[data-rate-close]').addEventListener('click', () => dialog.close());
    @if($rateErrors->any()) open(); @endif
})();
</script>
