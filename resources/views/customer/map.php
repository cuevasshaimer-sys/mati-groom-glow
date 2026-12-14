<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../app/Services/MatiCityBoundary.php';

AuthMiddleware::requireRole('customer');
$mapConfig = MatiCityBoundary::getMapConfig();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shop map - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/../../../public/assets/css/style.css') ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <p class="eyebrow">MATI CITY · DAVAO ORIENTAL</p>
    <h1>Shop locator map</h1>
    <p>Explore approved Mati Groom &amp; Glow shops alongside places mapped by OpenStreetMap. External map listings are not verified or registered businesses.</p>

    <div class="map-filters">
        <div>
            <label for="map-search">Search shop name or barangay</label>
            <input id="map-search" type="search" maxlength="100"
                   placeholder="Enter a shop name or barangay">
        </div>
        <div>
            <label for="map-category">Category</label>
            <select id="map-category">
                <option value="all">All Shops</option>
                <option value="barbershop">Barbershops</option>
                <option value="salon">Salons</option>
            </select>
        </div>
    </div>

    <p id="map-status" class="map-status" role="status" aria-live="polite">Loading approved registered shops…</p>
    <p id="map-external-status" class="map-status" role="status" aria-live="polite">Loading existing OpenStreetMap places…</p>
    <p id="map-empty" class="empty-state" hidden></p>

    <div class="map-legend" aria-label="Map legend for external and registered shops">
        <strong>Map legend</strong>
        <span><i class="map-legend__swatch map-legend__swatch--barbershop" aria-hidden="true"></i> Brown = External Barbershop</span>
        <span><i class="map-legend__swatch map-legend__swatch--salon" aria-hidden="true"></i> Cream = External Salon</span>
        <span><i class="map-legend__swatch map-legend__swatch--barbershop map-legend__swatch--registered" aria-hidden="true"></i> Highlighted brown = Registered Barbershop</span>
        <span><i class="map-legend__swatch map-legend__swatch--salon map-legend__swatch--registered" aria-hidden="true"></i> Highlighted cream = Registered Salon</span>
    </div>

    <div class="map-layout">
        <div id="map" role="application" aria-label="Map of registered and external Mati City businesses"></div>
        <section class="map-shop-panel" aria-label="Map results">
            <h2>Map results <span id="map-result-count"></span></h2>
            <div id="map-shop-list" class="map-shop-list"></div>
        </section>
    </div>
    <p class="map-attribution">
        Boundary: geoBoundaries, sourced from NAMRIA, PSA, and OCHA Philippines (2020), CC BY 3.0 IGO.
        Map tiles and external place data: © OpenStreetMap contributors, ODbL 1.0.
        External places are community-mapped data, may be incomplete, and are not business verification or endorsement.
    </p>
</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.matiMapLocator = {
    apiUrl: <?= json_encode(
        BASE_URL . '/api/shops.php?map=1',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>,
    externalApiUrl: <?= json_encode(
        BASE_URL . '/api/overpass-shops.php',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>,
    detailsUrl: <?= json_encode(
        PROJECT_URL . '/resources/views/customer/shop-details.php?id=',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>,
    imageBaseUrl: <?= json_encode(
        BASE_URL . '/',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>,
    map: <?= json_encode(
        $mapConfig,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?>
};
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/map-markers.js?v=<?= (int) filemtime(__DIR__ . '/../../../public/assets/js/map-markers.js') ?>" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/map-locator.js?v=<?= (int) filemtime(__DIR__ . '/../../../public/assets/js/map-locator.js') ?>" defer></script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
