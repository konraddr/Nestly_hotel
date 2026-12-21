/*
 * Nestly – mapa cieplna gęstości obiektów w katalogu (T84).
 *
 * Dane: te same obiekty co pinezki (window.nestlyMapHotels) – wszystkie spełniające filtry.
 * Warstwa jest zawsze widoczna pod pinezkami z cenami. Obiekty są grupowane w kratki o boku CELL px
 * na ekranie; liczba obiektów w kratce daje kolor (niebieski = min, czerwony = max). Legenda pokazuje
 * min i max dla widocznej części mapy. Po przybliżeniu / przesunięciu mapy wszystko liczy się od nowa.
 */
document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('hotels-map');
    const map = window.nestlyHotelsMap;
    if (!mapElement || !map || typeof L === 'undefined') {
        return;
    }

    // te same obiekty co pinezki (wszystkie spełniające filtry)
    const points = (window.nestlyMapHotels || [])
        .filter(h => Number.isFinite(+h.lat) && Number.isFinite(+h.lng))
        .map(h => L.latLng(+h.lat, +h.lng));

    const wrap = mapElement.closest('.map-wrap') || mapElement.parentElement;
    const legend = wrap.querySelector('[data-heat-legend]');
    const minLabel = wrap.querySelector('[data-heat-min]');
    const maxLabel = wrap.querySelector('[data-heat-max]');

    const CELL = 48;          // bok kratki grupującej w px
    const RADIUS = 56;        // promień plamy ciepła w px
    const STOPS = [           // kolory legendy: min → max
        [0.00, [37, 99, 235]],
        [0.25, [6, 182, 212]],
        [0.45, [132, 204, 22]],
        [0.65, [250, 204, 21]],
        [0.82, [249, 115, 22]],
        [1.00, [220, 38, 38]],
    ];

    // tablica 256 kolorów do zamiany intensywności na barwę
    const palette = new Uint8ClampedArray(256 * 3);
    for (let i = 0; i < 256; i++) {
        const t = i / 255;
        let k = 1;
        while (k < STOPS.length - 1 && STOPS[k][0] < t) k++;
        const [t0, c0] = STOPS[k - 1];
        const [t1, c1] = STOPS[k];
        const f = t1 === t0 ? 0 : Math.min(1, Math.max(0, (t - t0) / (t1 - t0)));
        for (let c = 0; c < 3; c++) palette[i * 3 + c] = c0[c] + (c1[c] - c0[c]) * f;
    }

    const HeatLayer = L.Layer.extend({
        onAdd: function (leafletMap) {
            this._map = leafletMap;
            this._canvas = L.DomUtil.create('canvas', 'nestly-heat-layer leaflet-zoom-hide');
            this._canvas.style.pointerEvents = 'none';
            this._canvas.style.opacity = '0.75';
            leafletMap.getPanes().overlayPane.appendChild(this._canvas);
            leafletMap.on('moveend zoomend resize', this._redraw, this);
            this._redraw();
        },
        onRemove: function (leafletMap) {
            leafletMap.off('moveend zoomend resize', this._redraw, this);
            this._canvas.remove();
        },
        _redraw: function () {
            const size = this._map.getSize();
            const canvas = this._canvas;
            canvas.width = size.x;
            canvas.height = size.y;
            L.DomUtil.setPosition(canvas, this._map.containerPointToLayerPoint([0, 0]));

            // 1) grupowanie obiektów w kratki (z marginesem poza ekranem)
            const cells = new Map();
            const margin = RADIUS;
            points.forEach(latlng => {
                const p = this._map.latLngToContainerPoint(latlng);
                if (p.x < -margin || p.y < -margin || p.x > size.x + margin || p.y > size.y + margin) return;
                const key = Math.floor(p.x / CELL) + ':' + Math.floor(p.y / CELL);
                const cell = cells.get(key) || { n: 0, x: 0, y: 0 };
                cell.n++;
                cell.x += p.x;
                cell.y += p.y;
                cells.set(key, cell);
            });

            const counts = [...cells.values()].map(c => c.n);
            const min = counts.length ? Math.min(...counts) : 0;
            const max = counts.length ? Math.max(...counts) : 0;
            updateLegend(min, max);

            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, size.x, size.y);
            if (!counts.length) return;

            // 2) plamy w skali szarości: jasność = udział kratki w maksimum
            cells.forEach(cell => {
                const cx = cell.x / cell.n;
                const cy = cell.y / cell.n;
                // skala pierwiastkowa: pojedyncze obiekty są widoczne, a największe skupisko nadal czerwone
                const share = max === min ? 1 : Math.sqrt((cell.n - min) / (max - min));
                const alpha = 0.18 + 0.82 * share; // kolor: min = początek legendy (niebieski), max = koniec (czerwony)
                const gradient = ctx.createRadialGradient(cx, cy, 0, cx, cy, RADIUS);
                gradient.addColorStop(0, 'rgba(0,0,0,' + alpha + ')');
                gradient.addColorStop(1, 'rgba(0,0,0,0)');
                ctx.fillStyle = gradient;
                ctx.beginPath();
                ctx.arc(cx, cy, RADIUS, 0, Math.PI * 2);
                ctx.fill();
            });

            // 3) zamiana jasności na kolory legendy
            const image = ctx.getImageData(0, 0, size.x, size.y);
            const data = image.data;
            for (let i = 0; i < data.length; i += 4) {
                const a = data[i + 3];
                if (a === 0) continue;
                const idx = Math.min(255, a) * 3;
                data[i] = palette[idx];
                data[i + 1] = palette[idx + 1];
                data[i + 2] = palette[idx + 2];
                data[i + 3] = Math.min(235, a * 2.4); // widoczność; brzegi plam łagodnie zanikają
            }
            ctx.putImageData(image, 0, 0);
        },
    });

    function updateLegend(min, max) {
        if (!legend) return;
        minLabel.textContent = min;
        maxLabel.textContent = max;
        legend.hidden = max === 0;
    }

    if (points.length) {
        new HeatLayer().addTo(map);
    }
});
