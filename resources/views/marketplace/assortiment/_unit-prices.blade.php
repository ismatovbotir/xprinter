{{-- Optional prices for a whole box, pallet and so on. $units: product units or null (then showUnitPrices() is called when a model is chosen). $saved: UnitPrice rows. --}}
@php
    $typed = old('unit_prices') ?? ($saved ?? collect())->mapWithKeys(fn ($p) => [$p->product_unit_id => ['retail' => $p->retail, 'wholesale' => $p->wholesale]])->all();
    $unitErrors = collect($errors->getMessages())->filter(fn ($m, $key) => str_starts_with($key, 'unit_prices.'))->map(fn ($m) => $m[0]);
@endphp
<fieldset id="unit-prices" class="m-0 hidden! rounded-xl border border-line p-4">
    <legend class="px-1.5 text-sm font-semibold text-ink">{{ __('parts.unit_prices') }}</legend>
    <p class="m-0 mb-3 text-xs text-muted">{{ __('parts.unit_prices_hint') }}</p>
    <div data-rows class="flex flex-col gap-4"></div>
</fieldset>
<script>
(function () {
    const box = document.getElementById('unit-prices');
    const rows = box.querySelector('[data-rows]');
    const typed = {{ Js::from((object) $typed) }};
    const errors = {{ Js::from((object) $unitErrors->all()) }};
    const labels = {retail: @json(__('cabinet.price_retail')), wholesale: @json(__('cabinet.price_partner'))};
    const pieces = {retail: document.querySelector('[name="price_retail"]'), wholesale: document.querySelector('[name="price_wholesale"]')};

    function field(unit, kind) {
        const wrap = document.createElement('div');
        wrap.className = 'form-group m-0';
        const label = document.createElement('label');
        label.className = 'form-label';
        label.htmlFor = 'unit-' + unit.id + '-' + kind;
        label.textContent = unit.label + ' · ' + labels[kind];
        const input = document.createElement('input');
        const name = 'unit_prices.' + unit.id + '.' + kind;
        Object.assign(input, {id: label.htmlFor, type: 'number', min: 1, step: 1, name: 'unit_prices[' + unit.id + '][' + kind + ']', value: typed[unit.id]?.[kind] ?? ''});
        input.className = 'no-arrows form-input' + (errors[name] ? ' is-invalid' : '');
        input.dataset.kind = kind;
        input.dataset.quantity = unit.quantity;
        wrap.append(label, input);
        if (errors[name]) {
            const error = document.createElement('div');
            error.className = 'invalid-feedback block!';
            error.textContent = errors[name];
            wrap.append(error);
        }
        return wrap;
    }

    // The same number of single pieces, as a guide.
    function hints() {
        rows.querySelectorAll('input').forEach(function (input) {
            const piece = +pieces[input.dataset.kind].value;
            input.placeholder = piece > 0 ? String(piece * input.dataset.quantity) : '';
        });
    }

    window.showUnitPrices = function (units) {
        rows.replaceChildren(...units.map(function (unit) {
            const row = document.createElement('div');
            row.className = 'grid gap-4 sm:grid-cols-2';
            row.append(field(unit, 'retail'), field(unit, 'wholesale'));
            return row;
        }));
        box.classList.toggle('hidden!', !units.length);
        hints();
    };
    Object.values(pieces).forEach((input) => input.addEventListener('input', hints));
    window.showUnitPrices({{ Js::from(($units ?? collect())->map(fn ($u) => ['id' => $u->id, 'label' => $u->label(), 'quantity' => $u->quantity])->values()) }});
})();
</script>
