/*
 * Map in the location window: a tap or a drag sets the pin, the field keeps "latitude, longitude".
 * Yandex Maps (API v3) when YANDEX_MAPS_KEY is set and accepted; otherwise OpenStreetMap, which needs no key.
 * Search only moves the map: what we save is always the owner's own point.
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
let map, loading;

function point() {
    const m = input.value.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
    return m ? [+m[1], +m[2]] : null;
}

function picked([lat, lng]) {
    input.value = lat.toFixed(6) + ', ' + lng.toFixed(6);
    map.pin(point());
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

/** Moves the map to the chosen city and street while there is no pin yet. */
async function look() {
    if (!map || point() || !city.value) return;
    const option = city.selectedOptions[0];
    const place = [option.text, option.parentElement.label];
    const queries = [[...place], [option.text]];
    if (street.value.trim()) queries.unshift([street.value.trim(), ...place]);
    const asked = city.value + street.value;
    for (const query of queries) {
        try {
            const at = await map.find(query.filter(Boolean).join(', '));
            if (point() || asked !== city.value + street.value) return;
            if (at) return map.move(at, query.length === 3 ? 16 : 12);
        } catch (e) { return; /* no search: the owner moves the map by hand */ }
    }
}

async function show() {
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
city.addEventListener('change', look);
street.addEventListener('change', look);
input.addEventListener('change', () => {
    if (!map) return;
    map.pin(point());
    if (point()) map.move(point(), 16);
});
