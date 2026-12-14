'use strict';

(() => {
    const markerHtml = (categoryName, source = 'registered') => {
        const category = String(categoryName || '').toLowerCase();
        if (category !== 'barbershop' && category !== 'salon') {
            return null;
        }

        const isBarbershop = category === 'barbershop';
        const isRegistered = source === 'registered';
        const color = isBarbershop ? '#8B5E3C' : '#F2E5CE';
        const iconColor = isBarbershop ? '#FFFFFF' : '#68432A';
        const borderColor = isRegistered
            ? '#C5A36A'
            : isBarbershop ? '#FFFFFF' : '#68432A';
        const borderWidth = isRegistered ? 3 : 1.75;
        const categoryIcon = isBarbershop
            ? '<circle cx="13" cy="15" r="2.5"/><circle cx="23" cy="15" r="2.5"/><path d="M15 17l7 7M21 17l-7 7M15 14l8-5M21 14l-6-5"/>'
            : '<circle cx="18" cy="10" r="3.1"/><circle cx="12.5" cy="13.8" r="3.1"/><circle cx="14.6" cy="20.2" r="3.1"/><circle cx="21.4" cy="20.2" r="3.1"/><circle cx="23.5" cy="13.8" r="3.1"/><circle cx="18" cy="15.4" r="2.1"/>';
        const sourceBadge = isRegistered
            ? '<circle class="map-marker-icon__badge" cx="29" cy="8" r="5.5"/><path class="map-marker-icon__badge-check" d="m26.5 8 1.7 1.7 3.2-3.5"/>'
            : '';

        return `<svg class="map-marker-icon__svg" viewBox="0 0 36 44" role="img" aria-label="${isBarbershop ? 'Barbershop' : 'Salon'} · ${isRegistered ? 'registered and approved' : 'external listing'}"><path class="map-marker-icon__pin" d="M18 1C8.6 1 1 8.6 1 18c0 12 17 25 17 25s17-13 17-25C35 8.6 27.4 1 18 1Z" style="fill:${color};stroke:${borderColor};stroke-width:${borderWidth}"/><g class="map-marker-icon__symbol" style="stroke:${iconColor};fill:none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${categoryIcon}</g>${sourceBadge}</svg>`;
    };

    const markerIcon = (categoryName, source = 'registered') => {
        if (!window.L) {
            return null;
        }

        const html = markerHtml(categoryName, source);
        if (!html) {
            return null;
        }

        return window.L.divIcon({
            className: `map-marker-icon map-marker-icon--${source}`,
            html,
            iconSize: [36, 44],
            iconAnchor: [18, 43],
            popupAnchor: [0, -39],
        });
    };

    const createMap = (element, config) => {
        if (!window.L || !element || !config || !config.bounds || !config.center || !config.boundary) {
            throw new Error('Mati City map configuration is incomplete.');
        }

        const map = window.L.map(element, {
            maxBounds: config.bounds,
            maxBoundsViscosity: 1,
            minZoom: 11,
            maxZoom: 19,
        }).setView(config.center, 12);

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(map);

        window.L.geoJSON(config.boundary, {
            interactive: false,
            style: {
                color: '#8B5E3C',
                weight: 2,
                opacity: 0.8,
                fillColor: '#F2E5CE',
                fillOpacity: 0.04,
            },
        }).addTo(map);

        return map;
    };

    window.MatiCityMap = Object.freeze({
        createMap,
        markerIcon,
    });
})();
