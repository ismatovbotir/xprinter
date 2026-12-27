{{--
  Yandex map (JavaScript API v3) in the location window: a tap or a drag sets the pin, the field keeps "latitude, longitude".
  Yandex coordinates are [longitude, latitude]. Search only moves the map; what we save is always the owner's own point.
  Loaded when the window first opens. If the map can't load, the text field works as before.
--}}
<script>
(function () {
    const src = 'https://api-maps.yandex.ru/v3/?' + new URLSearchParams({
        apikey: @json(config('services.yandex.maps_key')),
        lang: @json(app()->getLocale() === 'en' ? 'en_RU' : 'ru_RU'), // Yandex has no Uzbek map
    });
    const dialog = document.getElementById('location-dialog');
    const box = document.getElementById('loc-map-box');
    const input = document.getElementById('loc-map');
    const hint = document.getElementById('loc-map-hint');
    const city = document.getElementById('loc-city');
    const street = document.getElementById('loc-street');
    const TASHKENT = [69.2797, 41.3111];
    let map, marker, loading;

    function point() {
        const m = input.value.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
        return m ? [+m[2], +m[1]] : null;
    }

    function load() {
        return loading ??= new Promise(function (resolve, reject) {
            if (window.ymaps3) return resolve();
            const script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = reject;
            document.head.append(script);
        }).then(() => window.ymaps3.ready).then(create);
    }

    function create() {
        const y = window.ymaps3;
        box.hidden = false;
        map = new y.YMap(box, {location: {center: point() || TASHKENT, zoom: point() ? 16 : 11}});
        map.addChild(new y.YMapDefaultSchemeLayer({}));
        map.addChild(new y.YMapDefaultFeaturesLayer({}));
        map.addChild(new y.YMapListener({layer: 'any', onClick: (object, event) => set(event.coordinates)}));
        hint.textContent = hint.dataset.pin;
    }

    function set(coordinates) {
        input.value = coordinates[1].toFixed(6) + ', ' + coordinates[0].toFixed(6);
        draw();
    }

    function draw() {
        const at = point();
        if (!at) {
            if (marker) map.removeChild(marker);
            marker = null;
        } else if (marker) {
            marker.update({coordinates: at});
        } else {
            const pin = document.createElement('div');
            pin.className = 'absolute size-9 -translate-x-1/2 -translate-y-full cursor-grab text-blue';
            pin.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" stroke="#fff" stroke-width="1.5"><path d="M12 23s8-7.6 8-13.5a8 8 0 1 0-16 0C4 15.4 12 23 12 23z"/><circle cx="12" cy="9.5" r="3" fill="#fff" stroke="none"/></svg>';
            marker = new window.ymaps3.YMapMarker({coordinates: at, draggable: true, onDragEnd: set}, pin);
            map.addChild(marker);
        }
    }

    // Moves the map to the chosen city and street while there is no pin yet.
    async function look() {
        if (!map || point() || !city.value) return;
        const option = city.selectedOptions[0];
        const text = [option.parentElement.label, option.text, street.value].filter(Boolean).join(', ');
        try {
            const found = await window.ymaps3.search({text: text});
            const center = found[0]?.geometry?.coordinates;
            if (center && !point()) map.setLocation({center: center, zoom: street.value ? 16 : 12, duration: 300});
        } catch (e) { /* search is not available for this key: the owner moves the map by hand */ }
    }

    function show() {
        load().then(function () {
            map.setLocation({center: point() || TASHKENT, zoom: point() ? 16 : 11});
            draw();
            look();
        }).catch(() => { box.hidden = true; });
    }

    document.addEventListener('location:open', show);
    if (dialog.open) show();
    city.addEventListener('change', look);
    street.addEventListener('change', look);
    input.addEventListener('change', function () {
        if (!map) return;
        draw();
        if (point()) map.setLocation({center: point(), zoom: 16});
    });
})();
</script>
