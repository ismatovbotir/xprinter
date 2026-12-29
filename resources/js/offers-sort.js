/*
 * Dealers' offers on the product page: by region and city (the order the page comes in), by price, or nearest first.
 * Distances are straight lines, counted here: the buyer's location never leaves the browser.
 * A dealer is one <tbody>: its versions move together, placed by the cheapest one in stock.
 * What is in stock always stays above what is not.
 */
const bar = document.getElementById('offers-sort');
const table = document.getElementById('offers-rows');

if (bar && table) {
    const rows = [...table.tBodies].map((el, place) => ({
        el,
        place,
        out: el.dataset.available === '1' ? 0 : 1,
        price: Number(el.dataset.price) || Infinity,
        points: JSON.parse(el.dataset.points),
        regions: JSON.parse(el.dataset.regions),
        km: Infinity,
    }));
    const status = bar.querySelector('[data-status]');
    const region = bar.querySelector('[data-region]');
    const compare = (a, b) => (a === b ? 0 : a < b ? -1 : 1); // Infinity - Infinity is NaN

    function km([lat1, lng1], [lat2, lng2]) {
        const rad = Math.PI / 180;
        const h = Math.sin((lat2 - lat1) * rad / 2) ** 2
            + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin((lng2 - lng1) * rad / 2) ** 2;
        return 12742 * Math.asin(Math.sqrt(h));
    }

    function show(mode, key, text = '') {
        rows.sort((a, b) => compare(a.out, b.out) || compare(key(a), key(b)) || compare(a.price, b.price));
        table.append(...rows.map((row) => row.el));
        bar.querySelectorAll('[data-sort]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.sort === mode)));
        if (region && mode !== 'region') region.value = '';
        status.textContent = text;
    }

    function near() {
        const failed = () => { status.textContent = bar.dataset.denied; };
        if (!navigator.geolocation) return failed();
        status.textContent = bar.dataset.wait;
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            rows.forEach((row) => {
                row.km = Math.min(Infinity, ...row.points.map((p) => km([coords.latitude, coords.longitude], p)));
                const label = row.el.querySelector('[data-distance]');
                label.hidden = row.km === Infinity;
                label.textContent = label.hidden ? '' : bar.dataset.km.replace(':n', row.km < 10 ? row.km.toFixed(1) : Math.round(row.km));
            });
            show('near', (row) => row.km, bar.dataset.near);
        }, failed, { timeout: 10000, maximumAge: 600000 });
    }

    bar.addEventListener('click', (e) => {
        const mode = e.target.closest('[data-sort]')?.dataset.sort;
        if (mode === 'place') show('place', (row) => row.place);
        if (mode === 'price') show('price', (row) => row.price);
        if (mode === 'near') near();
    });
    region?.addEventListener('change', () => (region.value
        ? show('region', (row) => (row.regions.includes(Number(region.value)) ? 0 : 1))
        : show('place', (row) => row.place)));

    bar.hidden = false;
}
