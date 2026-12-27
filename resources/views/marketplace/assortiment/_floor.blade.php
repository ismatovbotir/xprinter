{{-- Lowest retail price the dealer may enter, in the chosen currency. $floor: Pricing::floors() or null. --}}
<div id="price-floor" class="mt-1.5 text-xs text-muted" hidden></div>
<script>
(function () {
    const box = document.getElementById('price-floor');
    const currency = document.querySelector('select[name="currency"]');
    const text = { uzs: @json(__('cabinet.floor_hint', ['currency' => __('cabinet.som')])), usd: @json(__('cabinet.floor_hint', ['currency' => 'USD'])) };
    let floors = null;

    function render() {
        const min = floors && floors[currency.value];
        box.hidden = !min;
        if (min) box.textContent = text[currency.value].replace(':min', String(min).replace(/\B(?=(\d{3})+$)/g, '\u00a0'));
    }

    window.showPriceFloor = function (value) { floors = value; render(); };
    currency.addEventListener('change', render);
    window.showPriceFloor(@json($floor));
})();
</script>
