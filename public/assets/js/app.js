'use strict';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!input || input.type !== 'password') {
            return;
        }

        toggle.addEventListener('click', () => {
            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(isVisible));
            toggle.setAttribute(
                'aria-label',
                `${isVisible ? 'Hide' : 'Show'} ${input.dataset.passwordLabel || 'password'}`
            );
        });
    });

    document.querySelectorAll('[data-nav-toggle]').forEach((toggle) => {
        const menu = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!menu) {
            return;
        }

        const closeMenu = () => {
            menu.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const isOpen = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isOpen));
            menu.classList.toggle('is-open', !isOpen);
        });

        menu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeMenu);
        });
    });

    document.querySelectorAll('form.confirm-delete').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Are you sure you want to delete this item?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-location-picker]').forEach((picker) => {
        const form = picker.closest('form');
        const latitudeInput = form && form.querySelector('[name="latitude"]');
        const longitudeInput = form && form.querySelector('[name="longitude"]');
        const status = picker.parentElement.querySelector('[data-location-picker-status]');
        if (!form || !latitudeInput || !longitudeInput || !status) {
            return;
        }

        if (!window.L) {
            status.textContent = 'The map could not be loaded. Enter both coordinates above to add a location.';
            return;
        }

        const getCoordinates = () => {
            if (!latitudeInput.value && !longitudeInput.value) {
                return null;
            }

            const latitude = Number(latitudeInput.value);
            const longitude = Number(longitudeInput.value);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                || latitude < -90 || latitude > 90
                || longitude < -180 || longitude > 180) {
                return false;
            }
            return [latitude, longitude];
        };

        const initialCoordinates = getCoordinates();
        const map = window.L.map(picker).setView(
            Array.isArray(initialCoordinates) ? initialCoordinates : [6.95, 126.22],
            Array.isArray(initialCoordinates) ? 16 : 12
        );
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(map);

        let marker = null;
        const setMarker = (coordinates, writeInputs) => {
            if (!coordinates) {
                if (marker) {
                    marker.remove();
                    marker = null;
                }
                return;
            }

            if (writeInputs) {
                latitudeInput.value = coordinates[0].toFixed(7);
                longitudeInput.value = coordinates[1].toFixed(7);
            }
            if (!marker) {
                marker = window.L.marker(coordinates).addTo(map);
            } else {
                marker.setLatLng(coordinates);
            }
        };

        if (Array.isArray(initialCoordinates)) {
            setMarker(initialCoordinates, false);
            status.textContent = 'Current shop location is marked. Click the map to move it.';
        } else if (initialCoordinates === false) {
            status.textContent = 'Enter both valid coordinates or click the map to set the shop location.';
        } else {
            status.textContent = 'Click the map to set the correct shop location. No location is selected until you click.';
        }

        map.on('click', (event) => {
            const coordinates = [event.latlng.lat, event.latlng.lng];
            setMarker(coordinates, true);
            status.textContent = `Selected location: ${coordinates[0].toFixed(7)}, ${coordinates[1].toFixed(7)}.`;
        });

        const syncMarker = () => {
            const coordinates = getCoordinates();
            if (Array.isArray(coordinates)) {
                setMarker(coordinates, false);
                status.textContent = 'Location set. Click the map to choose a different point.';
            } else if (coordinates === false) {
                setMarker(null, false);
                status.textContent = 'Enter both valid coordinates or click the map to set the shop location.';
            } else {
                setMarker(null, false);
                status.textContent = 'Click the map to set the correct shop location. No location is selected until you click.';
            }
        };
        latitudeInput.addEventListener('input', syncMarker);
        longitudeInput.addEventListener('input', syncMarker);
        window.requestAnimationFrame(() => map.invalidateSize());
    });

    const searchForm = document.getElementById('homeSearchForm');
    const shopList = document.getElementById('homeShopList');
    const searchInput = document.getElementById('homeSearch');
    const categoryFilter = document.getElementById('homeCategoryFilter');
    const listingStatus = document.getElementById('homeListingStatus');
    const mapContainer = document.getElementById('homeMap');
    const mapFallback = document.getElementById('homeMapFallback');
    const mapStatus = document.getElementById('homeMapStatus');

    if (!searchForm || !shopList || !searchInput || !categoryFilter) {
        return;
    }

    let map;
    let markers;
    let loadSequence = 0;
    let latestShops = [];
    let externalPlaces = [];
    let externalPlacesSettled = false;
    let externalPlacesError = false;
    let externalPlacesStale = false;
    let mapError = false;

    const makePlaceholder = () => {
        const placeholder = document.createElement('div');
        placeholder.className = 'photo-placeholder';

        const text = document.createElement('div');
        const mark = document.createElement('span');
        mark.className = 'photo-placeholder__mark';
        mark.textContent = 'M&G';
        const caption = document.createElement('small');
        caption.textContent = 'Shop photo not provided';

        text.append(mark, caption);
        placeholder.append(text);
        return placeholder;
    };

    const makeShopCard = (shop) => {
        const card = document.createElement('article');
        card.className = 'shop-card shop-card--featured';

        const media = document.createElement('div');
        media.className = 'shop-card__media';
        if (shop.image_path) {
            const image = document.createElement('img');
            image.src = `${searchForm.dataset.baseUrl}/${shop.image_path}`;
            image.alt = `${shop.shop_name} shop photo`;
            image.loading = 'lazy';
            image.addEventListener('error', () => media.replaceChildren(makePlaceholder()), { once: true });
            media.append(image);
        } else {
            media.append(makePlaceholder());
        }

        const body = document.createElement('div');
        body.className = 'shop-card__body';

        const category = document.createElement('p');
        category.className = 'eyebrow';
        category.textContent = shop.category_name || 'Local shop';

        const title = document.createElement('h3');
        title.textContent = shop.shop_name;

        const location = document.createElement('p');
        location.textContent = [shop.address, shop.barangay].filter(Boolean).join(', ');

        body.append(category, title, location);
        if (shop.starting_price !== null && shop.starting_price !== '') {
            const price = document.createElement('p');
            price.className = 'shop-card__price';
            price.textContent = `Services from ${new Intl.NumberFormat('en-PH', {
                style: 'currency',
                currency: 'PHP',
            }).format(Number(shop.starting_price))}`;
            body.append(price);
        }

        const link = document.createElement('a');
        link.className = 'btn btn-outline';
        link.href = `${searchForm.dataset.signInUrl}`;
        link.textContent = 'Sign in to view details';
        body.append(link);
        card.append(media, body);
        return card;
    };

    const showShops = (shops) => {
        shopList.replaceChildren();
        if (!shops.length) {
            const empty = document.createElement('p');
            empty.className = 'home-empty';
            empty.textContent = 'No approved shop listings match this search yet. Please check back as verified local businesses join.';
            shopList.append(empty);
            return;
        }

        shops.slice(0, 6).forEach((shop) => shopList.append(makeShopCard(shop)));
    };

    const normalizeMapCategory = (shop) => {
        const category = String(shop.category_name || '').toLowerCase();
        return category === 'barbershop' || category === 'salon' ? category : '';
    };

    const hasMapCoordinates = (shop) => {
        if (shop.latitude === null || shop.latitude === ''
            || shop.longitude === null || shop.longitude === '') {
            return false;
        }

        const latitude = Number(shop.latitude);
        const longitude = Number(shop.longitude);
        const bounds = window.matiCityMapConfig.bounds;
        return Number.isFinite(latitude) && Number.isFinite(longitude)
            && latitude >= bounds[0][0] && latitude <= bounds[1][0]
            && longitude >= bounds[0][1] && longitude <= bounds[1][1];
    };

    const normalizeShopName = (name) => String(name || '')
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

    const showMap = (shops) => {
        if (!mapContainer || !mapFallback) {
            return;
        }

        if (!window.L) {
            mapFallback.hidden = false;
            mapFallback.textContent = 'Map preview needs an internet connection to load the map library.';
            return;
        }

        if (
            !window.MatiCityMap
            || typeof window.MatiCityMap.createMap !== 'function'
            || !window.matiCityMapConfig
        ) {
            mapFallback.hidden = false;
            mapFallback.textContent = 'The verified Mati City boundary could not be loaded.';
            return;
        }

        if (!map && !mapError) {
            try {
                map = window.MatiCityMap.createMap(
                    mapContainer,
                    window.matiCityMapConfig
                );
                markers = window.L.featureGroup().addTo(map);
            } catch (error) {
                mapError = true;
                console.error('Unable to initialize the public Mati City map:', error);
            }
        }
        if (!map || !markers) {
            mapFallback.hidden = false;
            mapFallback.textContent = 'The map preview could not be initialized. Map locations cannot be shown right now.';
            return;
        }

        const search = searchInput.value.trim().toLocaleLowerCase();
        const selectedOption = categoryFilter.options[categoryFilter.selectedIndex];
        const categoryLabel = selectedOption ? selectedOption.textContent.toLowerCase() : '';
        const selectedCategory = categoryLabel.indexOf('barber') !== -1
            ? 'barbershop'
            : categoryLabel.indexOf('salon') !== -1 ? 'salon' : '';
        const locatedShops = shops.filter(hasMapCoordinates);
        const matchedExternalPlaces = externalPlaces.filter((place) => {
            const placeCategory = normalizeMapCategory(place);
            const searchText = [
                place.shop_name,
                place.address,
                place.phone,
                place.email,
            ].filter(Boolean).join(' ').toLocaleLowerCase();
            return hasMapCoordinates(place)
                && placeCategory
                && (!selectedCategory || placeCategory === selectedCategory)
                && searchText.includes(search);
        });
        const uniqueExternalPlaces = matchedExternalPlaces.filter((place) => {
            const placeName = normalizeShopName(place.shop_name);
            if (!placeName) {
                return true;
            }
            return !locatedShops.some((shop) => {
                return normalizeShopName(shop.shop_name) === placeName
                    && distanceInMeters(shop, place) <= 120;
            });
        });
        const mapResults = [
            ...locatedShops.map((shop) => ({ shop, source: 'registered' })),
            ...uniqueExternalPlaces.map((shop) => ({ shop, source: 'external' })),
        ];

        markers.clearLayers();
        const placedMarkers = [];
        mapResults.forEach(({ shop, source }) => {
            const category = normalizeMapCategory(shop);
            const icon = window.MatiCityMap.markerIcon(category, source);
            if (!icon) {
                return;
            }

            const marker = window.L.marker(
                [Number(shop.latitude), Number(shop.longitude)],
                { icon, title: shop.shop_name || 'Name not listed in OpenStreetMap' }
            );
            const popup = document.createElement('div');
            const sourceLabel = document.createElement('span');
            sourceLabel.className = `map-result-source map-result-source--${source}`;
            sourceLabel.textContent = source === 'registered'
                ? 'REGISTERED · Mati Groom & Glow'
                : 'EXTERNAL · OpenStreetMap';

            const title = document.createElement('strong');
            const categoryLine = document.createElement('p');
            const address = document.createElement('p');
            title.textContent = shop.shop_name || 'Name not listed in OpenStreetMap';
            categoryLine.textContent = shop.category_name || category;
            address.textContent = source === 'registered'
                ? [shop.address, shop.barangay].filter(Boolean).join(', ') || 'Address not provided'
                : shop.address || 'Address not listed in OpenStreetMap';
            popup.append(sourceLabel, title, categoryLine, address);

            if (source === 'registered') {
                if (shop.description) {
                    const description = document.createElement('p');
                    description.textContent = shop.description;
                    popup.append(description);
                }
                [['Phone', shop.phone], ['Email', shop.email]]
                    .forEach(([label, value]) => {
                        if (!value) {
                            return;
                        }
                        const contact = document.createElement('p');
                        contact.textContent = `${label}: ${value}`;
                        popup.append(contact);
                    });
                if (shop.opening_time || shop.closing_time) {
                    const hours = document.createElement('p');
                    hours.textContent = `Hours: ${shop.opening_time || 'Not listed'} – ${shop.closing_time || 'Not listed'}`;
                    popup.append(hours);
                }
                if (shop.starting_price !== null && shop.starting_price !== '') {
                    const amount = Number(shop.starting_price);
                    if (Number.isFinite(amount)) {
                        const price = document.createElement('p');
                        price.textContent = `Services from ${new Intl.NumberFormat('en-PH', {
                            style: 'currency',
                            currency: 'PHP',
                        }).format(amount)}`;
                        popup.append(price);
                    }
                }

                const servicesHeading = document.createElement('strong');
                const servicesList = document.createElement('ul');
                const services = Array.isArray(shop.services) ? shop.services : [];
                servicesHeading.textContent = 'Available services';
                if (services.length) {
                    services.forEach((service) => {
                        const item = document.createElement('li');
                        const amount = Number(service.price);
                        const price = Number.isFinite(amount)
                            ? new Intl.NumberFormat('en-PH', {
                                style: 'currency',
                                currency: 'PHP',
                            }).format(amount)
                            : 'Price not listed';
                        item.textContent = `${service.name}: ${price}`;
                        servicesList.append(item);
                    });
                } else {
                    const item = document.createElement('li');
                    item.textContent = 'No services or prices listed';
                    servicesList.append(item);
                }
                popup.append(servicesHeading, servicesList);

                if (shop.image_path) {
                    const photo = document.createElement('img');
                    photo.className = 'map-popup__photo';
                    photo.src = `${searchForm.dataset.baseUrl}/${String(shop.image_path).replace(/^\/+/, '')}`;
                    photo.alt = `${shop.shop_name} shop photo`;
                    photo.loading = 'lazy';
                    photo.addEventListener('error', () => photo.remove(), { once: true });
                    popup.append(photo);
                }

                if (shop.phone) {
                    const phone = document.createElement('p');
                    phone.textContent = `Phone: ${shop.phone}`;
                    popup.append(phone);
                }

                const details = document.createElement('a');
                details.href = `${searchForm.dataset.detailsUrl}${encodeURIComponent(shop.id)}`;
                details.textContent = 'View Details';
                popup.append(details);
            } else {
                [['Phone', shop.phone], ['Email', shop.email], ['Hours', shop.opening_hours]]
                    .forEach(([label, value]) => {
                        if (!value) {
                            return;
                        }
                        const detail = document.createElement('p');
                        detail.textContent = `${label}: ${value}`;
                        popup.append(detail);
                    });

                if (shop.website) {
                    try {
                        const website = new URL(shop.website);
                        if (['http:', 'https:'].includes(website.protocol)) {
                            const websiteLink = document.createElement('a');
                            websiteLink.href = website.href;
                            websiteLink.target = '_blank';
                            websiteLink.rel = 'noopener noreferrer';
                            websiteLink.textContent = 'Website';
                            popup.append(websiteLink);
                        }
                    } catch (error) {
                        console.warn('Skipping an invalid OpenStreetMap website URL:', error);
                    }
                }

                const sourceLink = document.createElement('a');
                sourceLink.href = `https://www.openstreetmap.org/${encodeURIComponent(shop.osm_type)}/${encodeURIComponent(shop.osm_id)}`;
                sourceLink.target = '_blank';
                sourceLink.rel = 'noopener noreferrer';
                sourceLink.textContent = 'View OpenStreetMap source';
                popup.append(sourceLink);
            }

            marker.bindPopup(popup);
            markers.addLayer(marker);
            placedMarkers.push(shop);
        });

        if (mapStatus) {
            mapStatus.textContent = externalPlacesSettled
                ? `${locatedShops.length} approved registered shop${locatedShops.length === 1 ? '' : 's'} and ${uniqueExternalPlaces.length} external OpenStreetMap place${uniqueExternalPlaces.length === 1 ? '' : 's'} shown.`
                : 'Loading external OpenStreetMap places…';
            if (externalPlacesError) {
                mapStatus.textContent = 'External OpenStreetMap places are temporarily unavailable; approved registered shops remain separate.';
            } else if (externalPlacesStale) {
                mapStatus.textContent += ' External results are from the cached OpenStreetMap data.';
            }
        }

        if (!placedMarkers.length) {
            mapFallback.hidden = false;
            if (search || selectedCategory) {
                mapFallback.textContent = 'No map results match this search and category.';
            } else if (!externalPlacesSettled) {
                mapFallback.textContent = 'Loading OpenStreetMap barbershop and salon places…';
            } else if (externalPlacesError) {
                mapFallback.textContent = 'External OpenStreetMap places could not be loaded, and no approved registered shop locations are available.';
            } else if (shops.length) {
                mapFallback.textContent = 'No approved shops in this search have valid Mati City map locations.';
            } else {
                mapFallback.textContent = 'No approved registered shops or matching OpenStreetMap places with locations are available in Mati City right now.';
            }
            map.setView(window.matiCityMapConfig.center, 12);
            window.requestAnimationFrame(() => map.invalidateSize());
            return;
        }

        mapFallback.hidden = true;
        if (placedMarkers.length === 1) {
            map.setView([Number(placedMarkers[0].latitude), Number(placedMarkers[0].longitude)], 14);
        } else {
            map.fitBounds(markers.getBounds().pad(0.15), { maxZoom: 14 });
        }
        window.requestAnimationFrame(() => map.invalidateSize());
    };

    const loadShops = async () => {
        const requestSequence = ++loadSequence;

        const status = listingStatus;
        if (status) {
            status.textContent = 'Loading approved listings…';
        }

        const params = new URLSearchParams();
        params.set('map', '1');
        const search = searchInput.value.trim();
        const categoryId = categoryFilter.value;
        if (search) {
            params.set('search', search);
        }
        if (categoryId) {
            params.set('category_id', categoryId);
        }

        try {
            const response = await fetch(`${searchForm.dataset.apiUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                throw new Error(`Shop search returned ${response.status}.`);
            }

            const payload = await response.json();
            if (requestSequence !== loadSequence) {
                return;
            }
            if (!Array.isArray(payload.data)) {
                throw new Error('Shop search response was invalid.');
            }

            latestShops = payload.data;
            showShops(latestShops);
            showMap(latestShops);
            if (status) {
                status.textContent = latestShops.length
                    ? `${latestShops.length} approved listing${latestShops.length === 1 ? '' : 's'} found.`
                    : 'No approved listings found for this search.';
            }
        } catch (error) {
            if (requestSequence !== loadSequence) {
                return;
            }
            console.error('Unable to load public shop listings:', error);
            latestShops = [];
            showMap(latestShops);
            if (status) {
                status.textContent = 'Listings could not be loaded. Please try again later.';
            }
            shopList.replaceChildren();
            const errorMessage = document.createElement('p');
            errorMessage.className = 'home-empty';
            errorMessage.textContent = 'We could not load approved listings right now.';
            shopList.append(errorMessage);
        }
    };

    const loadExternalPlaces = async () => {
        try {
            const response = await fetch(searchForm.dataset.externalApiUrl, {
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
                return normalizeMapCategory(place)
                    && hasMapCoordinates(place);
            });
            externalPlacesStale = payload.stale === true;
            externalPlacesError = false;
        } catch (error) {
            console.error('Unable to load public Mati City OpenStreetMap places:', error);
            externalPlaces = [];
            externalPlacesStale = false;
            externalPlacesError = true;
        } finally {
            externalPlacesSettled = true;
            showMap(latestShops);
        }
    };

    searchForm.addEventListener('submit', (event) => {
        event.preventDefault();
        loadShops();
        document.getElementById('featured')?.scrollIntoView({ behavior: 'smooth' });
    });
    categoryFilter.addEventListener('change', loadShops);
    document.querySelectorAll('[data-home-category]').forEach((button) => {
        button.addEventListener('click', () => {
            categoryFilter.value = button.dataset.homeCategory;
            loadShops();
            document.getElementById('featured')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    loadShops();
    loadExternalPlaces();
    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            loadShops();
        }
    }, 60000);
});
