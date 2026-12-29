@extends('layouts.marketplace')
@section('title', __('cabinet.add_product'))
@section('breadcrumb', __('cabinet.assortment'))

@php
    $local = fn ($model) => $model ? (($model->translations->firstWhere('lang', app()->getLocale()) ?? $model->translations->first())?->name ?? $model->slug ?? "#{$model->id}") : null;
    // Options the dealer picks for its own stock (colour, interface), by category.
    $variants = $categories->mapWithKeys(fn ($c) => [$c->id => $c->parameters->filter(fn ($p) => $p->pivot->is_variant)->map(fn ($p) => [
        'id' => $p->id, 'name' => $local($p), 'tag' => $p->is_tag,
        'values' => $p->values->map(fn ($v) => ['id' => $v->id, 'name' => $local($v)])->values(),
    ])->values()]);
@endphp

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('cabinet.add_product') }}</h1>
        <div class="page-subtitle">{{ __('steps.subtitle') }}</div>
    </div>
    <a href="{{ route('marketplace.assortiment.index') }}" class="btn btn-ghost">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('cabinet.back') }}
    </a>
</div>

@if($categories->isEmpty())
<div class="card p-10 text-center text-muted">{{ __('cabinet.all_added') }}</div>
@else
<form method="POST" action="{{ route('marketplace.assortiment.store') }}" id="add-form" class="max-w-4xl"
      data-start-category="{{ request()->integer('category') ?: '' }}">
    @csrf
    @if(!$company->trial_started_at)
    <input type="hidden" name="subscription_accepted" id="subscription_accepted" value="0">
    <div class="sub-hint mb-4">{{ __('subscription.status_not_started') }}</div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger mb-4">@foreach(array_unique($errors->all()) as $message)<div>{{ $message }}</div>@endforeach</div>
    @endif

    <ol class="m-0 mb-5 grid list-none grid-cols-3 gap-2 p-0">
        @foreach([1 => 'steps.category', 2 => 'steps.product', 3 => 'steps.price'] as $n => $text)
        <li>
            <button type="button" data-step-tab="{{ $n }}" disabled
                    class="group flex w-full cursor-pointer flex-col gap-1 rounded-xl border border-line bg-surface px-3 py-2.5 text-left font-sans disabled:cursor-default aria-[current=step]:border-blue aria-[current=step]:bg-bg-blue sm:px-4">
                <span class="text-[13px] font-bold text-muted group-aria-[current=step]:text-blue-deep">{{ $n }}. {{ __($text) }}</span>
                <span data-step-value="{{ $n }}" class="block h-4 w-full truncate text-xs text-ink-soft"></span>
            </button>
        </li>
        @endforeach
    </ol>

    <div id="step-pick">
        <input type="search" id="product-search" class="form-input mb-4 w-full" placeholder="{{ __('steps.search') }}" aria-label="{{ __('steps.search') }}" autocomplete="off">

        <div id="step-category" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($categories as $category)
            <button type="button" data-category="{{ $category->id }}" data-name="{{ $local($category) }}"
                    class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4 text-left font-sans transition hover:border-blue hover:bg-bg-blue">
                <span class="min-w-0">
                    @if($category->parent)<span class="block text-xs text-muted">{{ $local($category->parent) }}</span>@endif
                    <span class="block text-[15px] font-semibold text-ink">{{ $local($category) }}</span>
                </span>
                <span class="shrink-0 rounded-full bg-blue-soft px-2.5 py-0.5 text-xs font-semibold text-blue-deep">{{ $category->products->count() }}</span>
            </button>
            @endforeach
        </div>

        <div id="step-product" class="hidden! grid gap-3 sm:grid-cols-2">
            @foreach($categories as $category)
            @foreach($category->products as $product)
            @php $name = $product->translation?->name ?? $product->model_number; @endphp
            <label data-product data-in="{{ $category->id }}" data-find="{{ mb_strtolower($product->model_number.' '.$name) }}"
                   class="flex cursor-pointer items-center gap-3 rounded-2xl border border-line bg-surface p-3 transition hover:border-blue hover:bg-bg-blue has-checked:border-blue has-checked:bg-bg-blue">
                <input type="radio" name="product_id" value="{{ $product->id }}" class="size-4 shrink-0 accent-blue"
                       data-name="{{ $product->model_number }}" data-packing="{{ $product->packing() }}"
                       data-units="{{ json_encode($product->units->map(fn ($u) => ['id' => $u->id, 'label' => $u->label(), 'quantity' => $u->quantity])) }}"
                       data-values="{{ json_encode($product->parameterValues->pluck('id')) }}"
                       @checked((int) old('product_id', request()->integer('product')) === $product->id)>
                @if($product->photo)<img src="{{ Storage::disk('public')->url($product->photo) }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-lg bg-white object-contain">@endif
                <span class="min-w-0">
                    <span class="block font-semibold text-ink">{{ $product->model_number }}</span>
                    @if($name !== $product->model_number)<span class="block truncate text-xs text-muted">{{ $name }}</span>@endif
                </span>
            </label>
            @endforeach
            @endforeach
        </div>
        <p id="nothing-found" class="hidden! py-8 text-center text-muted">{{ __('steps.nothing') }}</p>
        <p class="mt-5 text-sm text-muted">{{ __('part_flow.not_found') }} <a href="{{ route('marketplace.parts.create') }}" class="font-semibold text-blue">{{ __('part_flow.new') }} →</a></p>
    </div>

    <div id="step-price" class="hidden! card p-6">
        <div class="flex flex-col gap-4">
            @if($again)<p class="m-0 rounded-xl bg-bg-blue px-4 py-3 text-sm text-ink-soft">{{ __('cabinet.version_hint', ['model' => $again->model_number]) }}</p>@endif
            <div id="variant-fields" class="grid gap-4 empty:hidden sm:grid-cols-2"></div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="form-group">
                    <label class="form-label" for="p-currency">{{ __('cabinet.currency') }}</label>
                    <select id="p-currency" name="currency" class="form-input">
                        <option value="uzs" @selected(old('currency', 'uzs') === 'uzs')>{{ __('cabinet.uzs') }}</option>
                        <option value="usd" @selected(old('currency') === 'usd')>{{ __('cabinet.usd') }}</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="p-retail">{{ __('cabinet.price_retail') }}</label>
                    <input id="p-retail" type="number" name="price_retail" class="no-arrows form-input @error('price_retail') error @enderror" value="{{ old('price_retail') }}" min="1" step="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="p-partner">{{ __('cabinet.price_partner') }}</label>
                    <input id="p-partner" type="number" name="price_wholesale" class="no-arrows form-input @error('price_wholesale') error @enderror" value="{{ old('price_wholesale') }}" min="1" step="1" required>
                </div>
            </div>

            <div id="quote" class="rounded-xl bg-bg-blue px-4 py-3 hidden! text-sm text-ink-soft">
                {{ __('steps.buyers_see') }} <b id="quote-price" class="text-ink"></b>@if($company->vat_status === 'payer') <span class="text-muted">({{ __('steps.with_vat') }})</span>@endif
            </div>

            @include('marketplace.assortiment._unit-prices')

            <div class="grid items-end gap-4 sm:grid-cols-3">
                <div class="form-group">
                    <label class="form-label" for="p-quantity">{{ __('cabinet.quantity') }}</label>
                    <span id="p-packing" class="order-last form-hint empty:hidden"></span>
                    <input id="p-quantity" type="number" name="quantity" class="form-input" value="{{ old('quantity') }}" placeholder="{{ __('cabinet.quantity_ph') }}" min="0">
                </div>
                <label class="flex cursor-pointer items-center gap-2.5 pb-3 text-sm text-ink sm:col-span-2">
                    <input type="hidden" name="is_available" value="0">
                    <input type="checkbox" name="is_available" value="1" class="size-4 accent-blue" @checked(old('is_available', '1') === '1')>
                    {{ __('steps.in_stock') }}
                </label>
            </div>

            <div class="flex flex-wrap gap-3 border-t border-line pt-5">
                <button type="submit" class="btn btn-primary">{{ __('cabinet.add_to_assortment') }}</button>
                <button type="submit" name="again" value="version" id="save-version" class="btn btn-ghost hidden!">{{ __('cabinet.save_version') }}</button>
                <button type="submit" name="again" value="1" class="btn btn-ghost">{{ __('steps.save_more') }}</button>
            </div>
        </div>
    </div>
</form>
@endif

@if(!$company->trial_started_at)
@php
    $subPrice = number_format(\App\Models\SiteSetting::current()->subscriptionPrice(), 0, '.', ' ');
    $subDays  = config('subscription.trial_days');
@endphp
{{-- First product = start of the subscription trial: show the short terms before saving. --}}
<dialog id="sub-modal" class="sub-modal" aria-labelledby="sub-modal-title">
    <form method="dialog" class="sub-modal-box">
        <div class="sub-modal-badge">{{ $subDays }} / {{ $subPrice }}</div>
        <h2 id="sub-modal-title" class="sub-modal-title">{{ __('subscription.modal_title') }}</h2>
        <p class="sub-modal-lead">{{ __('subscription.modal_lead') }}</p>
        <ul class="sub-modal-list">
            <li>{{ __('subscription.point_trial', ['days' => $subDays]) }}</li>
            <li>{{ __('subscription.point_price', ['price' => $subPrice]) }}</li>
            <li>{{ __('subscription.point_pay') }}</li>
            <li>{{ __('subscription.point_expired') }}</li>
            <li>{{ __('subscription.point_terms') }}</li>
        </ul>
        @if(\App\Models\PartnerTerm::current())
        <a href="{{ route('partners.terms') }}" target="_blank" class="sub-modal-link">{{ __('subscription.read_terms') }} ↗</a>
        @endif
        <label class="sub-modal-check">
            <input type="checkbox" id="sub-accept"> {{ __('subscription.accept') }}
        </label>
        <div class="sub-modal-actions">
            <button value="cancel" class="btn btn-secondary">{{ __('subscription.cancel') }}</button>
            <button type="button" id="sub-continue" class="btn btn-primary" disabled>{{ __('subscription.continue') }}</button>
        </div>
    </form>
</dialog>
<style>
    .sub-hint { font-size: 13px; color: var(--blue-deep, #0040B8); background: var(--bg-blue, #EAF2FD); border-radius: 10px; padding: 10px 12px; }
    .sub-modal { border: 0; padding: 0; border-radius: 16px; width: min(480px, calc(100vw - 32px)); box-shadow: 0 16px 40px rgba(0,40,120,.18); }
    .sub-modal::backdrop { background: rgba(10,27,61,.45); }
    .sub-modal-box { padding: 28px; display: flex; flex-direction: column; gap: 12px; }
    .sub-modal-badge { align-self: flex-start; font: 600 11px 'JetBrains Mono', monospace; letter-spacing: .08em; color: var(--blue, #0066FF); background: var(--bg-blue, #EAF2FD); padding: 4px 10px; border-radius: 9999px; }
    .sub-modal-title { font-family: 'Manrope', sans-serif; font-size: 20px; letter-spacing: -.02em; color: var(--ink, #0A1B3D); margin: 0; }
    .sub-modal-lead { margin: 0; color: var(--ink-soft, #2C3E5C); }
    .sub-modal-list { margin: 0; padding-left: 18px; display: grid; gap: 6px; color: var(--ink, #0A1B3D); font-size: 14px; }
    .sub-modal-link { font-size: 13px; color: var(--blue, #0066FF); }
    .sub-modal-check { display: flex; gap: 8px; align-items: center; font-weight: 600; margin-top: 4px; cursor: pointer; }
    .sub-modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
</style>
<script>
(function () {
    var form = document.getElementById('add-form');
    var modal = document.getElementById('sub-modal');
    var accepted = document.getElementById('subscription_accepted');
    var check = document.getElementById('sub-accept');
    var go = document.getElementById('sub-continue');
    check.addEventListener('change', function () { go.disabled = !check.checked; });
    var button = null;
    form.addEventListener('submit', function (e) {
        if (accepted.value !== '1' && form.checkValidity()) { e.preventDefault(); button = e.submitter; modal.showModal(); }
    });
    go.addEventListener('click', function () {
        accepted.value = '1';
        modal.close();
        form.requestSubmit(button);   // keeps "save and add another"
    });
})();
</script>
@endif

@if($categories->isNotEmpty())
<script>
(function () {
    const form = document.getElementById('add-form');
    const search = document.getElementById('product-search');
    const parts = {pick: 'step-pick', category: 'step-category', product: 'step-product', price: 'step-price', nothing: 'nothing-found'};
    for (const key in parts) parts[key] = document.getElementById(parts[key]);
    const cards = [...form.querySelectorAll('[data-product]')];
    const variants = @json($variants);
    const oldVariants = {{ Js::from((object) old('variant_values', [])) }};
    const taken = @json($taken), takenModel = @json($again?->id);
    const quote = document.getElementById('quote');
    let step = 1, category = null;

    const hide = (el, yes) => el.classList.toggle('hidden!', yes);
    const picked = () => form.querySelector('input[name="product_id"]:checked');

    function show(next) {
        step = next;
        const term = search.value.trim().toLowerCase();
        // Typing on the first step searches in all categories.
        const listing = step === 2 || (step === 1 && term !== '');
        hide(parts.pick, step === 3);
        hide(parts.price, step !== 3);
        hide(parts.category, listing);
        hide(parts.product, !listing);

        let found = 0;
        cards.forEach(function (card) {
            const fits = (step === 1 || card.dataset.in === category) && card.dataset.find.includes(term);
            hide(card, !fits);
            found += fits;
        });
        hide(parts.nothing, !listing || found > 0);

        const radio = picked();
        const chosen = form.querySelector('[data-category="' + category + '"]');
        form.querySelector('[data-step-value="1"]').textContent = chosen ? chosen.dataset.name : '';
        form.querySelector('[data-step-value="2"]').textContent = radio ? radio.dataset.name : '';
        form.querySelectorAll('[data-step-tab]').forEach(function (tab) {
            const n = +tab.dataset.stepTab;
            tab.disabled = n === step || (n === 2 && !category) || (n === 3 && !radio);
            n === step ? tab.setAttribute('aria-current', 'step') : tab.removeAttribute('aria-current');
        });
    }

    // The browser's Back button returns to the step before.
    function go(next) {
        search.value = '';
        history.pushState({step: next}, '');
        show(next);
        window.scrollTo({top: 0});
    }
    window.addEventListener('popstate', function (e) {
        const back = e.state?.step || 1;
        show(back === 3 && !picked() ? 1 : back);
    });

    function chooseCategory(id) {
        if (category !== id && picked()) picked().checked = false;
        category = id;
    }

    function chooseProduct(radio) {
        category = radio.closest('[data-product]').dataset.in;
        renderVariants(variants[category] || [], JSON.parse(radio.dataset.values || '[]'), +radio.value === takenModel ? taken : []);
        hide(document.getElementById('save-version'), !(variants[category] || []).some((param) => !param.tag));
        document.getElementById('p-packing').textContent = radio.dataset.packing;
        showUnitPrices(JSON.parse(radio.dataset.units || '[]'));
    }

    // The model's own values come first; when it has only one, it is already chosen.
    function renderVariants(list, own, used) {
        const box = document.getElementById('variant-fields');
        box.replaceChildren(...list.map(function (param) {
            if (param.tag) return tagBoxes(param);
            const wrap = document.createElement('div');
            wrap.className = 'form-group';
            const label = document.createElement('label');
            label.className = 'form-label';
            label.htmlFor = 'variant-' + param.id;
            label.textContent = param.name;
            const select = document.createElement('select');
            select.id = label.htmlFor;
            select.name = 'variant_values[' + param.id + ']';
            select.className = 'form-input';
            select.required = true;
            select.add(new Option(@json(__('cabinet.choose')), ''));
            const mine = param.values.filter((value) => own.includes(value.id));
            const rest = param.values.filter((value) => !own.includes(value.id));
            [[mine, @json(__('cabinet.values_own'))], [rest, @json(__('cabinet.values_other'))]].forEach(function ([values, title]) {
                if (!values.length) return;
                const group = mine.length ? document.createElement('optgroup') : select;
                if (group !== select) { group.label = title; select.append(group); }
                values.forEach(function (value) {
                    const option = new Option(value.name, value.id);
                    if (used.includes(value.id)) { option.disabled = true; option.text += @json(' — '.__('cabinet.version_added')); }
                    group.append(option);
                });
            });
            select.value = oldVariants[param.id] ?? (mine.length === 1 ? mine[0].id : '');
            if (select.selectedIndex < 0 || select.selectedOptions[0].disabled) select.value = '';
            wrap.append(label, select);
            return wrap;
        }));
    }

    // Color and the like: tick any number.
    function tagBoxes(param) {
        const set = document.createElement('fieldset');
        set.className = 'm-0 border-0 p-0';
        const legend = document.createElement('legend');
        legend.className = 'form-label p-0';
        legend.textContent = param.name;
        const row = document.createElement('div');
        row.className = 'flex flex-wrap gap-2';
        const chosen = [].concat(Object.values(oldVariants[param.id] ?? {})).map(String);
        param.values.forEach(function (value) {
            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-center gap-2 rounded-full border border-line px-3.5 py-2 text-sm text-ink has-checked:border-blue has-checked:bg-bg-blue';
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.name = 'variant_values[' + param.id + '][]';
            box.value = value.id;
            box.className = 'size-4 accent-blue';
            box.checked = chosen.includes(String(value.id));
            label.append(box, value.name);
            row.append(label);
        });
        set.append(legend, row);
        return set;
    }

    form.querySelectorAll('[data-category]').forEach((button) => button.addEventListener('click', function () {
        chooseCategory(button.dataset.category);
        go(2);
    }));
    // A click opens the price step; arrow keys only move between models, Enter or Space opens it.
    cards.forEach(function (card) {
        const radio = card.querySelector('input');
        card.addEventListener('click', function (e) {
            // The browser also sends a click to the radio on arrow keys: that one has no mouse position.
            if (e.target === radio && e.detail === 0) return show(step);
            if (e.target !== radio) e.preventDefault();
            radio.checked = true;
            chooseProduct(radio);
            go(3);
        });
        radio.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            radio.checked = true;
            chooseProduct(radio);
            go(3);
        });
    });
    form.querySelectorAll('[data-step-tab]').forEach((tab) => tab.addEventListener('click', function () {
        if (+tab.dataset.stepTab === 3) chooseProduct(picked());
        go(+tab.dataset.stepTab);
    }));
    search.addEventListener('input', () => show(step));
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });

    // What buyers will see, calculated by the server like on the public site.
    let timer, request = 0;
    function updateQuote() {
        clearTimeout(timer);
        const id = ++request;
        const value = form.elements.price_retail.value;
        if (!/^[1-9]\d*$/.test(value)) return hide(quote, true);
        timer = setTimeout(async function () {
            try {
                const response = await fetch(@json(route('marketplace.assortiment.quote')) + '?' + new URLSearchParams({value: value, currency: form.elements.currency.value}), {headers: {Accept: 'application/json'}});
                const price = response.ok ? (await response.json()).price : null;
                if (id !== request) return;
                hide(quote, !price);
                document.getElementById('quote-price').textContent = price || '';
            } catch (e) { hide(quote, true); }
        }, 300);
    }
    form.elements.price_retail.addEventListener('input', updateQuote);
    form.elements.currency.addEventListener('change', updateQuote);

    // After a failed save: the price step with what was typed. After "save and add another": the same category.
    const start = form.dataset.startCategory;
    if (picked()) {
        chooseProduct(picked());
        updateQuote();
        step = 3;
    } else if (start && form.querySelector('[data-category="' + CSS.escape(start) + '"]')) {
        category = start;
        step = 2;
    }
    history.replaceState({step: step}, '');
    show(step);
})();
</script>
@endif
@endsection
