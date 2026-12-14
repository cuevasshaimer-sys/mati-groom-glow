'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const config = window.matiMapLocator;
    const mapElement = document.getElementById('map');
    const searchInput = document.getElementById('map-search');
    const categoryFilter = document.getElementById('map-category');
    const status = document.getElementById('map-status');
    const externalStatus = document.getElementById('map-external-status');
    const emptyState = document.getElementById('map-empty');
    const resultCount = document.getElementById('map-result-count');
    const shopList = document.getElementById('map-shop-list');

    if (!config || !mapElement || !searchInput || !categoryFilter || !status || !externalStatus
        || !emptyState || !resultCount || !shopList) {
        return;
    }

    let shops = [];
    let externalPlaces = [];
    let hasLoaded = false;
    let registeredSettled = false;
    let externalSettled = false;
    let isLoading = false;
    let isLoadingExternal = false;
    let map = null;
    let markerLayer = null;
    const renderedMarkers = [];

    const categoryFor = (shop) => {
        const category = String(shop.category_name || '').toLowerCase();
        if (category === 'barbershop') {
            return 'barbershop';
        }
        if (category === 'salon') {
            return 'salon';
        }
        return '';
    };

    const pointInRing = (longitude, latitude, ring) => {
        let inside = false;
        const pointCount = ring.length;
        if (pointCount < 3) {
            return 0;
        }

        for (let current = 0, previous = pointCount - 1; current < pointCount; previous = current++) {
            const x1 = Number(ring[previous][0]);
            const y1 = Number(ring[previous][1]);
            const x2 = Number(ring[current][0]);
            const y2 = Number(ring[current][1]);
            const crossProduct = ((latitude - y1) * (x2 - x1))
                - ((longitude - x1) * (y2 - y1));

            if (
                Math.abs(crossProduct) <= 1e-10
                && longitude >= Math.min(x1, x2) - 1e-10
                && longitude <= Math.max(x1, x2) + 1e-10
                && latitude >= Math.min(y1, y2) - 1e-10
                && latitude <= Math.max(y1, y2) + 1e-10
            ) {
                return -1;
            }

            if ((y1 > latitude) !== (y2 > latitude)) {
                const intersection = x1 + ((latitude - y1) * (x2 - x1) / (y2 - y1));
                if (longitude < intersection) {
                    inside = !inside;
                }
            }
        }

        return inside ? 1 : 0;
    };

    const isInsideMatiBoundary = (latitude, longitude) => {
        const geometry = config.map.boundary && config.map.boundary.geometry;
        if (!geometry || !Array.isArray(geometry.coordinates)) {
            return false;
        }

        const polygons = geometry.type === 'Polygon'
            ? [geometry.coordinates]
            : geometry.type === 'MultiPolygon' ? geometry.coordinates : [];

        return polygons.some((polygon) => {
            if (!Array.isArray(polygon) || !Array.isArray(polygon[0])) {
                return false;
            }

            const outerResult = pointInRing(longitude, latitude, polygon[0]);
            if (outerResult === 0) {
                return false;
            }
            if (outerResult === -1) {
                return true;
            }

            const insideHole = polygon.slice(1).some((hole) => {
                const holeResult = pointInRing(longitude, latitude, hole);
                return holeResult === 1;
            });
            return !insideHole;
        });
    };

    const hasCoordinates = (shop) => {
        if (shop.latitude === null || shop.latitude === ''
            || shop.longitude === null || shop.longitude === '') {
            return false;
        }

        const latitude = Number(shop.latitude);
        const longitude = Number(shop.longitude);
        const bounds = config.map.bounds;
        return Number.isFinite(latitude) && Number.isFinite(longitude)
            && latitude >= bounds[0][0] && latitude <= bounds[1][0]
            && longitude >= bounds[0][1] && longitude <= bounds[1][1]
            && isInsideMatiBoundary(latitude, longitude);
    };

    const initializeMap = () => {
        if (
            window.L && window.MatiCityMap
            && typeof window.MatiCityMap.createMap === 'function'
        ) {
            map = window.MatiCityMap.createMap(mapElement, config.map);
            markerLayer = window.L.featureGroup().addTo(map);
        }
    };

    const formatPrice = (price) => {
        const amount = Number(price);
        return Number.isFinite(amount)
            ? new Intl.NumberFormat('en-PH', {
                style: 'currency',
                currency: 'PHP',
            }).format(amount)
            : `₱${price}`;
    };

    const safeWebsite = (website) => {
        try {
            const url = new URL(website);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
        } catch (_error) {
            return '';
        }
    };

    const makeSourceLabel = (source) => {
        const label = document.createElement('span');
        label.className = `map-result-source map-result-source--${source}`;
        label.textContent = source === 'registered'
            ? 'REGISTERED · Mati Groom & Glow'
            : 'EXTERNAL · OpenStreetMap';
        return label;
    };

    const makeRegisteredPopup = (shop) => {
        const popup = document.createElement('div');
        popup.className = 'map-popup map-popup--featured';

        const media = document.createElement('div');
        media.className = 'map-popup__media';
        if (shop.image_path) {
            const photo = document.createElement('img');
            photo.className = 'map-popup__photo';
            photo.src = `${config.imageBaseUrl}${String(shop.image_path).replace(/^\/+/, '')}`;
            photo.alt = `${shop.shop_name} shop photo`;
            photo.loading = 'lazy';
            photo.addEventListener('error', () => photo.remove(), { once: true });
            media.append(photo);
        } else {
            media.classList.add('map-popup__media--empty');
            media.textContent = 'Shop photo not provided';
        }
        popup.append(media);

        const content = document.createElement('div');
        content.className = 'map-popup__content';
        content.append(makeSourceLabel('registered'));
        const category = document.createElement('span');
        category.className = 'map-popup__category';
        category.textContent = shop.category_name;
        content.append(category);

        const title = document.createElement('strong');
        title.className = 'map-popup__title';
        title.textContent = shop.shop_name;
        content.append(title);

        const address = [shop.address, shop.barangay].filter(Boolean).join(', ');
        const addressLine = document.createElement('p');
        addressLine.className = 'map-popup__address';
        addressLine.textContent = address || 'Address not provided';
        content.append(addressLine);

        if (shop.description) {
            const description = document.createElement('p');
            description.className = 'map-popup__address';
            description.textContent = shop.description;
            content.append(description);
        }

        if (shop.phone) {
            const phone = document.createElement('p');
            phone.className = 'map-popup__address';
            phone.textContent = `Phone: ${shop.phone}`;
            content.append(phone);
        }
        if (shop.email) {
            const email = document.createElement('p');
            email.className = 'map-popup__address';
            email.textContent = `Email: ${shop.email}`;
            content.append(email);
        }

        const ratingLine = document.createElement('p');
        ratingLine.className = 'map-popup__rating';
        const reviewCount = Number(shop.review_count) || 0;
        const averageRating = Number(shop.average_rating);
        if (reviewCount > 0 && Number.isFinite(averageRating)) {
            const stars = document.createElement('span');
            stars.className = 'map-popup__stars';
            stars.setAttribute('aria-label', `${averageRating.toFixed(1)} out of 5 stars`);
            const filledStars = Math.max(0, Math.min(5, Math.round(averageRating)));
            stars.textContent = '★'.repeat(filledStars) + '☆'.repeat(5 - filledStars);
            ratingLine.append(
                document.createTextNode(`${averageRating.toFixed(1)} `),
                stars,
                document.createTextNode(` (${reviewCount})`)
            );
        } else {
            ratingLine.textContent = 'No reviews yet';
        }
        content.append(ratingLine);

        const hours = document.createElement('p');
        hours.className = 'map-popup__hours';
        hours.textContent = shop.opening_time || shop.closing_time
            ? `Hours: ${shop.opening_time || 'Not listed'} – ${shop.closing_time || 'Not listed'}`
            : 'Hours not listed';
        content.append(hours);

        if (shop.starting_price !== null && shop.starting_price !== '') {
            const price = document.createElement('p');
            price.className = 'map-popup__price';
            price.textContent = `Services from ${formatPrice(shop.starting_price)}`;
            content.append(price);
        }

        const services = Array.isArray(shop.services) ? shop.services : [];
        if (services.length) {
            const servicesHeading = document.createElement('strong');
            servicesHeading.className = 'map-popup__services-heading';
            servicesHeading.textContent = 'Services and prices';
            content.append(servicesHeading);

            const servicesList = document.createElement('ul');
            servicesList.className = 'map-popup__services';
            services.forEach((service) => {
                const item = document.createElement('li');
                item.textContent = `${service.name}: ${formatPrice(service.price)}`;
                servicesList.append(item);
            });
            content.append(servicesList);
        }

        const actions = document.createElement('div');
        actions.className = 'map-popup__actions';
        const directions = document.createElement('a');
        directions.href = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${shop.latitude},${shop.longitude}`)}`;
        directions.target = '_blank';
        directions.rel = 'noopener noreferrer';
        directions.className = 'map-popup__directions';
        directions.textContent = 'Directions';
        actions.append(directions);
        const link = document.createElement('a');
        link.href = `${config.detailsUrl}${encodeURIComponent(shop.id)}`;
        link.className = 'map-popup__details';
        link.textContent = 'View details';
        actions.append(link);
        content.append(actions);
        popup.append(content);
        return popup;
    };

    const makeExternalPopup = (place) => {
        const popup = document.createElement('div');
        popup.className = 'map-popup map-popup--external';

        const content = document.createElement('div');
        content.className = 'map-popup__content';
        content.append(makeSourceLabel('external'));

        const category = document.createElement('span');
        category.className = 'map-popup__category';
        category.textContent = place.category_name;
        content.append(category);

        const title = document.createElement('strong');
        title.className = 'map-popup__title';
        title.textContent = place.shop_name || 'Name not listed in OpenStreetMap';
        content.append(title);

        const address = document.createElement('p');
        address.className = 'map-popup__address';
        address.textContent = place.address || 'Address not listed in OpenStreetMap';
        content.append(address);

        [['Phone', place.phone], ['Email', place.email], ['Hours', place.opening_hours]]
            .forEach(([label, value]) => {
                if (!value) {
                    return;
                }
                const line = document.createElement('p');
                line.className = 'map-popup__address';
                line.textContent = `${label}: ${value}`;
                content.append(line);
            });

        const sourceLink = document.createElement('a');
        sourceLink.href = `https://www.openstreetmap.org/${encodeURIComponent(place.osm_type)}/${encodeURIComponent(place.osm_id)}`;
        sourceLink.target = '_blank';
        sourceLink.rel = 'noopener noreferrer';
        sourceLink.className = 'map-popup__details';
        sourceLink.textContent = 'View OpenStreetMap source';
        content.append(sourceLink);

        const website = safeWebsite(place.website || '');
        if (website) {
            const websiteLink = document.createElement('a');
            websiteLink.href = website;
            websiteLink.target = '_blank';
            websiteLink.rel = 'noopener noreferrer';
            websiteLink.className = 'map-popup__details';
            websiteLink.textContent = 'Website';
            content.append(websiteLink);
        }

        popup.append(content);
        return popup;
    };

    const clearMapMarkers = () => {
        if (markerLayer) {
            markerLayer.clearLayers();
        }
        renderedMarkers.splice(0, renderedMarkers.length);
    };

    const addMapMarker = (shop, source, markerKey, popup) => {
        const latitude = Number(shop.latitude);
        const longitude = Number(shop.longitude);
        const title = shop.shop_name || 'Name not listed in OpenStreetMap';

        if (!markerLayer || !window.L || !window.MatiCityMap) {
            return null;
        }

        const marker = window.L.marker(
            [latitude, longitude],
            {
                title,
                icon: window.MatiCityMap.markerIcon(categoryFor(shop), source),
            }
        );
        marker.bindPopup(popup);
        markerLayer.addLayer(marker);
        renderedMarkers.push({ marker, markerKey, latitude, longitude, popup });
        return marker;
    };

    const focusMarker = (markerKey) => {
        const markerEntry = renderedMarkers.find((item) => item.markerKey === markerKey);
        if (!markerEntry || !map) {
            return;
        }

        map.setView(
            [markerEntry.latitude, markerEntry.longitude],
            16
        );
        markerEntry.marker.openPopup();
    };

    const normalizedName = (name) => String(name || '')
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]/g, '');

    const distanceInMeters = (first, second) => {
        const radians = (degrees) => degrees * Math.PI / 180;
        const latitudeDelta = radians(Number(second.latitude) - Number(first.latitude));
        const longitudeDelta = radians(Number(second.longitude) - Number(first.longitude));
        const firstLatitude = radians(Number(first.latitude));
        const secondLatitude = radians(Number(second.latitude));
        const haversine = Math.sin(latitudeDelta / 2) ** 2
            + Math.cos(firstLatitude) * Math.cos(secondLatitude)
            * Math.sin(longitudeDelta / 2) ** 2;
        return 6371000 * 2 * Math.atan2(Math.sqrt(haversine), Math.sqrt(1 - haversine));
    };

    const isDuplicateOfRegisteredShop = (place) => {
        const placeName = normalizedName(place.shop_name);
        if (!placeName) {
            return false;
        }

        return shops.some((shop) => {
            return hasCoordinates(shop)
                && normalizedName(shop.shop_name) === placeName
                && distanceInMeters(shop, place) <= 120;
        });
    };

    const render = (fitMap) => {
        const search = searchInput.value.trim().toLocaleLowerCase();
        const selectedCategory = categoryFilter.value;
        const uniqueExternalPlaces = externalPlaces.filter((place) => {
            return !isDuplicateOfRegisteredShop(place);
        });
        const results = [
            ...shops.map((shop) => ({ shop, source: 'registered' })),
            ...uniqueExternalPlaces.map((shop) => ({ shop, source: 'external' })),
        ].filter(({ shop }) => {
            const searchText = [
                shop.shop_name,
                shop.address,
                shop.barangay,
                shop.phone,
                shop.email,
            ].filter(Boolean).join(' ').toLocaleLowerCase();
            const category = categoryFor(shop);
            return searchText.includes(search)
                && (selectedCategory === 'all' || category === selectedCategory);
        });

        resultCount.textContent = `(${results.length})`;
        shopList.replaceChildren();
        clearMapMarkers();

        results.forEach(({ shop, source }) => {
            const card = document.createElement('article');
            card.className = `map-shop-card map-shop-card--${source}`;
            card.append(makeSourceLabel(source));

            const heading = document.createElement('h3');
            heading.textContent = shop.shop_name || 'Name not listed in OpenStreetMap';
            card.append(heading);

            const category = document.createElement('p');
            category.className = 'eyebrow';
            category.textContent = shop.category_name;
            card.append(category);

            const address = document.createElement('p');
            address.textContent = source === 'registered'
                ? [shop.address, shop.barangay].filter(Boolean).join(', ')
                : shop.address || 'Address not listed in OpenStreetMap';
            card.append(address);

            if (shop.phone || (source === 'registered' && shop.email)) {
                const contact = document.createElement('p');
                contact.className = 'meta';
                contact.textContent = [
                    shop.phone ? `Phone: ${shop.phone}` : '',
                    shop.email ? `Email: ${shop.email}` : '',
                ].filter(Boolean).join(' · ');
                card.append(contact);
            }

            const shopHasCoordinates = hasCoordinates(shop);
            if (map && shopHasCoordinates) {
                const markerKey = source === 'registered'
                    ? `registered-${shop.id}`
                    : `external-${shop.osm_type}-${shop.osm_id}`;
                const marker = addMapMarker(
                    shop,
                    source,
                    markerKey,
                    source === 'registered'
                        ? makeRegisteredPopup(shop)
                        : makeExternalPopup(shop)
                );
                if (marker) {
                    const focusButton = document.createElement('button');
                    focusButton.type = 'button';
                    focusButton.className = 'btn btn-outline';
                    focusButton.textContent = 'Show on map';
                    focusButton.addEventListener('click', () => focusMarker(markerKey));
                    card.append(focusButton);
                }
            } else if (source === 'registered') {
                const missingLocation = document.createElement('p');
                missingLocation.className = 'map-location-missing';
                missingLocation.textContent = shopHasCoordinates
                    ? 'This shop has coordinates, but the map library is unavailable.'
                    : 'Map location not added. The shop owner can add the correct location from Edit shop.';
                card.append(missingLocation);
            }

            const details = document.createElement('a');
            details.className = 'map-details-link';
            if (source === 'registered') {
                details.href = `${config.detailsUrl}${encodeURIComponent(shop.id)}`;
                details.textContent = 'View registered shop details';
            } else {
                details.href = `https://www.openstreetmap.org/${encodeURIComponent(shop.osm_type)}/${encodeURIComponent(shop.osm_id)}`;
                details.target = '_blank';
                details.rel = 'noopener noreferrer';
                details.textContent = 'View OpenStreetMap source';
            }
            card.append(details);
            shopList.append(card);
        });

        if (registeredSettled && externalSettled && !results.length) {
            emptyState.textContent = shops.length || externalPlaces.length
                ? 'No map results match this search and category.'
                : 'No approved registered shops or matching OpenStreetMap places are available in Mati City right now. OpenStreetMap may not list every local business.';
            emptyState.hidden = false;
        } else {
            emptyState.hidden = true;
        }

        if (!map || !markerLayer) {
            if (!map) {
                mapElement.textContent = 'The map library could not be loaded. The shop results are still available below.';
            }
        } else if (fitMap || (registeredSettled && externalSettled && !window.matiMapInitialFitDone)) {
            const locatedMarkers = renderedMarkers;
            if (locatedMarkers.length === 1) {
                map.setView([locatedMarkers[0].latitude, locatedMarkers[0].longitude], 14);
            } else if (locatedMarkers.length > 1) {
                map.fitBounds(markerLayer.getBounds().pad(0.15), { maxZoom: 14 });
            } else {
                map.setView(config.map.center, 12);
            }
            if (registeredSettled && externalSettled) {
                window.matiMapInitialFitDone = true;
            }
        }

        window.requestAnimationFrame(() => {
            if (map) {
                map.invalidateSize();
            }
        });
    };

    const loadShops = async () => {
        if (isLoading) {
            return;
        }
        isLoading = true;
        if (!hasLoaded) {
            status.textContent = 'Loading approved registered shops…';
        }

        try {
            const response = await fetch(config.apiUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error(`Shop map request returned ${response.status}.`);
            }

            const payload = await response.json();
            if (!Array.isArray(payload.data)) {
                throw new Error('Shop map response was invalid.');
            }

            shops = payload.data;
            hasLoaded = true;
            status.textContent = `${shops.length} approved registered shop${shops.length === 1 ? '' : 's'} loaded from Mati Groom & Glow.`;
        } catch (error) {
            console.error('Unable to load approved Mati City shops:', error);
            status.textContent = hasLoaded
                ? 'Could not refresh registered shop locations. Previously loaded shops are still shown.'
                : 'Registered shop listings could not be loaded. OpenStreetMap results may still be available.';
        } finally {
            isLoading = false;
            registeredSettled = true;
            render(false);
        }
    };

    const loadExternalPlaces = async () => {
        if (isLoadingExternal) {
            return;
        }
        isLoadingExternal = true;
        externalStatus.textContent = 'Loading existing OpenStreetMap places…';

        try {
            const response = await fetch(config.externalApiUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error(`OpenStreetMap places request returned ${response.status}.`);
            }

            const payload = await response.json();
            if (!Array.isArray(payload.data)) {
                throw new Error('OpenStreetMap places response was invalid.');
            }

            externalPlaces = payload.data.filter((place) => {
                return ['barbershop', 'salon'].includes(place.category_name)
                    && hasCoordinates(place);
            });
            const count = externalPlaces.length;
            externalStatus.textContent = payload.stale
                ? `${count} OpenStreetMap place${count === 1 ? '' : 's'} shown from cached data; a fresh lookup is temporarily unavailable.`
                : count
                    ? `${count} existing OpenStreetMap place${count === 1 ? '' : 's'} found in the Mati City boundary. These are not verified or registered here.`
                    : 'No matching places are currently mapped in OpenStreetMap. Not all Mati businesses may be listed.';
        } catch (error) {
            console.error('Unable to load existing Mati City OpenStreetMap places:', error);
            externalPlaces = [];
            externalStatus.textContent = 'OpenStreetMap places are temporarily unavailable. Approved registered shops remain separate and available.';
        } finally {
            isLoadingExternal = false;
            externalSettled = true;
            render(false);
        }
    };

    searchInput.addEventListener('input', () => render(true));
    categoryFilter.addEventListener('change', () => render(true));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            loadShops();
            loadExternalPlaces();
        }
    });

    try {
        initializeMap();
    } catch (error) {
        console.error('Unable to initialize the Mati City map:', error);
        mapElement.textContent = 'The map could not be initialized. The shop results are still available below.';
    }
    loadShops();
    loadExternalPlaces();
    window.setInterval(loadShops, 60000);
});
