/*
 * Map in the location window: a tap or a drag sets the pin, the field keeps "latitude, longitude".
 * Yandex Maps (API v3) when YANDEX_MAPS_KEY is set and accepted; otherwise OpenStreetMap, which needs no key.
 * Region, city and street move the map; the pin fills in the address.
 * Yandex search only moves the map: the saved point is the owner's own, the address comes from OpenStreetMap.
 * Points here are [latitude, longitude]. The map is loaded when the window first opens.
 */
const TASHKENT = [41.3111, 69.2797];
const PIN = '<svg viewBox="0 0 24 24" width="36" height="36" fill="#0066FF" stroke="#fff" stroke-width="1.5"><path d="M12 23s8-7.6 8-13.5a8 8 0 1 0-16 0C4 15.4 12 23 12 23z"/><circle cx="12" cy="9.5" r="3" fill="#fff" stroke="none"/></svg>';

const dialog = document.getElementById('location-dialog');
const box = document.getElementById('loc-map-box');
const input = document.getElementById('loc-map');
const hint = document.getElementById('loc-map-hint');
const city = document.getElementById('loc-city');
const street = document.getElementById('loc-street');
const region = document.getElementById('loc-region');
const postal = document.getElementById('loc-postal');
const suggestion = document.getElementById('loc-suggestion');
const placeholder = city.options[0];
const groups = [...city.querySelectorAll('optgroup')];
// Region part of ISO 3166-2:UZ → how the region's Uzbek name begins, without apostrophes.
const REGIONS = {
    AN: 'andijon', BU: 'buxoro', FA: 'fargona', JI: 'jizzax', NG: 'namangan', NW: 'navoiy', QA: 'qashqadaryo', QR: 'qoraqalpogiston',
    SA: 'samarqand', SI: 'sirdaryo', SU: 'surxondaryo', TK: 'toshkent shahri', TO: 'toshkent viloyati', XO: 'xorazm',
};
let map, loading, described = 0;
let settled = true; // false: the pin's city could not be found in the list, so the owner chooses it for this pin
let filled = {}; // what the pin has written into the fields: that may be replaced, the owner's own text may not

function point() {
    const m = input.value.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
    return m ? [+m[1], +m[2]] : null;
}

function picked([lat, lng]) {
    input.value = lat.toFixed(6) + ', ' + lng.toFixed(6);
    map.pin(point());
    settled = false;
    describe(point());
}

function yandexScript() {
    return new Promise((resolve, reject) => {
        setTimeout(() => reject(new Error('timeout')), 8000);
        const script = document.createElement('script');
        script.src = 'https://api-maps.yandex.ru/v3/?' + new URLSearchParams({ apikey: box.dataset.yandexKey, lang: box.dataset.yandexLang });
        script.onload = resolve;
        script.onerror = () => reject(new Error('key not accepted or no connection'));
        document.head.append(script);
    });
}

async function yandex() {
    await yandexScript();
    const y = window.ymaps3;
    await y.ready;
    const flip = ([a, b]) => [b, a]; // Yandex keeps longitude first
    const view = new y.YMap(box, { location: { center: flip(point() || TASHKENT), zoom: 11 } });
    view.addChild(new y.YMapDefaultSchemeLayer({}));
    view.addChild(new y.YMapDefaultFeaturesLayer({}));
    view.addChild(new y.YMapListener({ layer: 'any', onClick: (object, event) => picked(flip(event.coordinates)) }));
    let marker;

    return {
        move: (at, zoom) => view.setLocation({ center: flip(at), zoom }),
        pin(at) {
            if (marker) view.removeChild(marker);
            marker = null;
            if (!at) return;
            const el = document.createElement('div');
            el.className = 'absolute size-9 -translate-x-1/2 -translate-y-full cursor-grab';
            el.innerHTML = PIN;
            marker = new y.YMapMarker({ coordinates: flip(at), draggable: true, onDragEnd: (c) => picked(flip(c)) }, el);
            view.addChild(marker);
        },
        async find(text) {
            const found = await y.search({ text });
            const at = found[0]?.geometry?.coordinates;
            return at ? flip(at) : null;
        },
    };
}

async function openStreetMap() {
    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    const view = L.map(box).setView(point() || TASHKENT, 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
    }).addTo(view);
    view.on('click', (e) => picked([e.latlng.lat, e.latlng.lng]));
    const icon = L.divIcon({ html: PIN, className: '', iconSize: [36, 36], iconAnchor: [18, 36] });
    let marker;

    return {
        move(at, zoom) {
            view.invalidateSize(); // the window was closed or has another size now
            view.setView(at, zoom);
        },
        pin(at) {
            marker?.remove();
            marker = null;
            if (!at) return;
            marker = L.marker(at, { icon, draggable: true, autoPan: true, keyboard: false }).addTo(view);
            marker.on('dragend', () => picked([marker.getLatLng().lat, marker.getLatLng().lng]));
        },
        async find(text) {
            const answer = await fetch('https://nominatim.openstreetmap.org/search?' + new URLSearchParams({ format: 'jsonv2', limit: 1, countrycodes: 'uz', q: text }));
            const [found] = await answer.json();
            return found ? [+found.lat, +found.lon] : null;
        },
    };
}

function load() {
    return loading ??= (async () => {
        if (box.dataset.yandexKey) {
            try {
                return await yandex();
            } catch (e) {
                console.warn('Yandex map did not load (' + e.message + '), OpenStreetMap is used. Check YANDEX_MAPS_KEY.');
                box.replaceChildren();
            }
        }
        return openStreetMap();
    })();
}

/** Moves the map to the chosen region, city or street. A pin that is already set stays where it is. */
async function look() {
    if (!map || point()) return;
    const area = region.value && region.selectedOptions[0].text;
    const town = city.value && city.selectedOptions[0].text;
    const typed = street.value.trim();
    const queries = [];
    if (town && typed) queries.push([16, [typed, town, area]]);
    if (town) queries.push([12, [town, area]], [12, [town]]);
    if (area) queries.push([region.selectedOptions[0].dataset.name.includes('shahri') ? 11 : 9, [area]]);
    const asked = region.value + '|' + city.value + '|' + street.value;
    for (const [zoom, query] of queries) {
        try {
            const at = await map.find(query.filter(Boolean).join(', '));
            if (point() || asked !== region.value + '|' + city.value + '|' + street.value) return;
            if (at) return map.move(at, zoom);
        } catch (e) { return; /* no search: the owner moves the map by hand */ }
    }
}

/** Only the cities of the chosen region stay in the list. */
function showCities() {
    const chosen = city.value;
    city.replaceChildren(placeholder, ...groups.filter((g) => !region.value || g.dataset.region === region.value));
    city.value = chosen;
    if (city.selectedIndex < 0) city.value = '';
}

/** Lower case without apostrophes: ' ’ ʻ ʼ, the last two count as letters for \p{L}. */
function letters(name) {
    return (name || '').toLowerCase().replace(/[^\p{L}\p{N}\s-]|\p{Lm}/gu, '');
}

/** "Chilonzor Tumani", "Farg‘ona shahri" → "chilonzor", "fargona" */
function plain(name) {
    return letters(name).replace(/\s+(shahri|shahar|tumani|hokimiyati)(?=\s|$)/g, '').trim();
}

/**
 * The address of the pin. From OpenStreetMap whichever map is shown: its data may be saved, Yandex search results may not.
 * Region and city are chosen in the lists; the street is filled in unless the owner typed their own.
 */
async function describe(at) {
    const mine = ++described;
    suggestion.hidden = true;
    let found;
    try {
        const answer = await fetch('https://nominatim.openstreetmap.org/reverse?' + new URLSearchParams({ format: 'jsonv2', zoom: 18, lat: at[0], lon: at[1], 'accept-language': 'uz' }));
        found = (await answer.json()).address;
    } catch (e) { return; /* the owner types the address */ }
    if (mine !== described || found?.country_code !== 'uz') return;

    const code = Object.entries(found).find(([key]) => key.startsWith('ISO3166-2'))?.[1].slice(3);
    const group = REGIONS[code] && groups.find((g) => letters(g.dataset.name).startsWith(REGIONS[code]));
    let known = false;
    if (group) {
        const names = [found.city, found.town, found.district, found.village, found.county, found.suburb].map(plain).filter(Boolean);
        const options = [...group.children];
        const match = names.map((name) => options.find((o) => plain(o.dataset.name) === name)).find(Boolean);
        region.value = group.dataset.region;
        showCities();
        if (match) city.value = match.value;
        known = settled = !!match;
    }

    const place = found.road || found.square || found.pedestrian || found.locality || found.neighbourhood || found.residential || found.suburb;
    const village = known ? null : (found.village || found.town || found.city);
    const text = [village, place, found.house_number].filter((part, i, all) => part && all.indexOf(part) === i).join(', ');
    if (!text) {
        if (street.value === filled.street) street.value = '';   // the previous pin's address
    } else if (!street.value.trim() || street.value === filled.street) {
        street.value = filled.street = text;
    } else if (street.value.trim() !== text) {
        suggestion.querySelector('[data-text]').textContent = text;
        suggestion.hidden = false;
    }
    if (!postal.value.trim() || postal.value === filled.postal) postal.value = filled.postal = found.postcode || '';
}

async function show() {
    filled = {};
    settled = true;
    described++;
    suggestion.hidden = true;
    region.value = city.selectedOptions[0]?.parentElement.dataset.region ?? '';
    showCities();
    box.hidden = false;
    try {
        map = await load();
    } catch (e) {
        loading = null;
        box.hidden = true; // the text field still works
        return;
    }
    hint.textContent = hint.dataset.pin;
    map.move(point() || TASHKENT, point() ? 16 : 11);
    map.pin(point());
    look();
}

document.addEventListener('location:open', show);
if (dialog.open) show();
// The next open sets the city by its number, so every city must be in the list again.
dialog.addEventListener('close', () => { region.value = ''; showCities(); });

/** Another region or city was chosen by hand: the old pin and the address it gave are not about this place. */
function elsewhere() {
    if (point() && !settled) return;
    described++;
    suggestion.hidden = true;
    input.value = '';
    map?.pin(null);
    if (street.value === filled.street) street.value = '';
    if (postal.value === filled.postal) postal.value = '';
    look();
}
region.addEventListener('change', () => { showCities(); elsewhere(); });
city.addEventListener('change', () => {
    region.value = city.selectedOptions[0]?.parentElement.dataset.region ?? region.value;
    elsewhere();
    settled = true;
});
suggestion.querySelector('button').addEventListener('click', () => {
    street.value = filled.street = suggestion.querySelector('[data-text]').textContent;
    suggestion.hidden = true;
});
street.addEventListener('change', look);
input.addEventListener('change', () => {
    if (!map) return;
    map.pin(point());
    if (point()) {
        map.move(point(), 16);
        describe(point());
    }
});
