document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('hotels-map');

    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    let hotels = [];

    try {
        hotels = JSON.parse(mapElement.dataset.hotels || '[]');
    } catch (error) {
        return;
    }

    if (!Array.isArray(hotels)) {
        hotels = [];
    }

    hotels = hotels.filter(function (hotel) {
        return hotel
            && Number.isFinite(Number(hotel.lat))
            && Number.isFinite(Number(hotel.lng));
    });

    const map = L.map('hotels-map');

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    if (hotels.length === 0) {
        map.setView([52.1, 19.4], 6);
        window.setTimeout(function () {
            map.invalidateSize();
        }, 250);
        return;
    }

    const bounds = L.latLngBounds([]);

    hotels.forEach(function (hotel) {
        const latitude = Number(hotel.lat);
        const longitude = Number(hotel.lng);
        const priceValue = hotel.price === null || hotel.price === undefined || hotel.price === ''
            ? null
            : Number(hotel.price);
        const label = Number.isFinite(priceValue)
            ? Math.round(priceValue) + ' zł'
            : (hotel.name || 'Oferta');
        const url = hotel.url || '#';

        const icon = L.divIcon({
            className: 'leaflet-price-pin-wrap',
            html: '<a href="' + escapeAttribute(url) + '" class="price-pin">' + escapeHtml(label) + '</a>',
            iconSize: [72, 36],
            iconAnchor: [36, 18],
        });

        L.marker([latitude, longitude], { icon: icon, keyboard: false }).addTo(map);
        bounds.extend([latitude, longitude]);
    });

    map.fitBounds(bounds, {
        padding: [48, 48],
        maxZoom: 14,
    });

    window.setTimeout(function () {
        map.invalidateSize();
    }, 250);
});

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function escapeAttribute(value) {
    return escapeHtml(value);
}
