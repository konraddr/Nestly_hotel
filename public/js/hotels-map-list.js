/*
 * Mapa katalogu /hotels.
 * Pinezki z ceną pokazują WSZYSTKIE obiekty spełniające filtry (dane z HotelController, T84).
 * Kliknięcie ceny otwiera wizytówkę obiektu (zdjęcie, nazwa, miejsce, ocena, cena)
 * z przyciskiem „Zobacz i zarezerwuj”. Pod pinezkami rysuje się mapa gęstości (hotels-heatmap.js).
 */
document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('hotels-map');

    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    let hotels = [];

    try {
        hotels = JSON.parse(mapElement.dataset.hotels || '[]');
    } catch (error) {
        hotels = [];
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

    // udostępnienie mapy i danych warstwie gęstości (hotels-heatmap.js, T84)
    window.nestlyHotelsMap = map;
    window.nestlyMapHotels = hotels;

    if (hotels.length === 0) {
        map.setView([52.1, 19.4], 6);
        window.setTimeout(function () {
            map.invalidateSize();
        }, 250);
        return;
    }

    const money = function (value) {
        return new Intl.NumberFormat('pl-PL', { maximumFractionDigits: 0 }).format(value) + ' zł';
    };

    const bounds = L.latLngBounds([]);
    let activePin = null;

    hotels.forEach(function (hotel) {
        const latitude = Number(hotel.lat);
        const longitude = Number(hotel.lng);
        const priceValue = hotel.price === null || hotel.price === undefined || hotel.price === ''
            ? null
            : Number(hotel.price);
        const label = Number.isFinite(priceValue) ? money(priceValue) : (hotel.name || 'Oferta');

        const icon = L.divIcon({
            className: 'leaflet-price-pin-wrap',
            html: '<span class="price-pin" role="button" tabindex="0">' + escapeHtml(label) + '</span>',
            iconSize: [72, 36],
            iconAnchor: [36, 18],
        });

        const marker = L.marker([latitude, longitude], { icon: icon, keyboard: true, riseOnHover: true }).addTo(map);

        marker.bindPopup(cardHtml(hotel, priceValue), {
            className: 'map-card-popup',
            closeButton: true,
            autoPanPadding: [24, 24],
            offset: [0, -14],
            maxWidth: 260,
            minWidth: 250,
        });

        marker.on('popupopen', function () {
            const pin = marker.getElement() && marker.getElement().querySelector('.price-pin');
            if (activePin) activePin.classList.remove('is-active');
            if (pin) {
                pin.classList.add('is-active');
                activePin = pin;
            }
        });
        marker.on('popupclose', function () {
            const pin = marker.getElement() && marker.getElement().querySelector('.price-pin');
            if (pin) pin.classList.remove('is-active');
        });

        bounds.extend([latitude, longitude]);
    });

    map.fitBounds(bounds, {
        padding: [48, 48],
        maxZoom: 14,
    });

    window.setTimeout(function () {
        map.invalidateSize();
    }, 250);

    function cardHtml(hotel, priceValue) {
        const image = hotel.photo
            ? '<img src="' + escapeAttribute(hotel.photo) + '" alt="' + escapeAttribute(hotel.name || '') + '" loading="lazy">'
            : '<div class="map-card-noimg"></div>';
        const place = [hotel.address, hotel.city].filter(Boolean).join(', ');
        const rating = hotel.rating
            ? '<span class="rating">★ ' + String(hotel.rating).replace('.', ',') + ' (' + Number(hotel.reviews || 0) + ')</span>'
            : '<span class="rating">Nowość</span>';
        const price = Number.isFinite(priceValue)
            ? '<span>od <strong>' + escapeHtml(money(priceValue)) + '</strong> / noc</span>'
            : '<span>Cena niedostępna</span>';
        const url = escapeAttribute(hotel.url || '#');

        return '<div class="map-card">'
            + '<a href="' + url + '" tabindex="-1">' + image + '</a>'
            + '<div class="map-card-body">'
            + (hotel.type ? '<span class="map-card-type">' + escapeHtml(hotel.type) + '</span>' : '')
            + '<h4>' + escapeHtml(hotel.name || 'Obiekt') + '</h4>'
            + (place ? '<p class="map-card-place">' + escapeHtml(place) + '</p>' : '')
            + '<div class="map-card-meta">' + price + rating + '</div>'
            + '<a href="' + url + '" class="primary-button small">Zobacz i zarezerwuj</a>'
            + '</div></div>';
    }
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
