<?php

require_once __DIR__ . '/../config/app.php';

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? 'customer';
    $destinations = [
        'admin' => '../resources/views/admin/dashboard.php',
        'owner' => '../resources/views/owner/dashboard.php',
        'customer' => '../resources/views/customer/dashboard.php',
    ];

    header('Location: ' . ($destinations[$role] ?? 'login.php'));
    exit;
}

require_once __DIR__ . '/../app/Services/MatiCityBoundary.php';
$mapConfig = MatiCityBoundary::getMapConfig();
$routes = require __DIR__ . '/../routes/web.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#241712">
    <meta name="description" content="Discover verified barbershops and salons in Mati City with Mati Groom & Glow.">
    <title>Mati Groom &amp; Glow | Find your local style</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<header class="site-header">
    <nav class="site-nav" aria-label="Main navigation">
        <a class="site-nav__brand" href="<?= e(BASE_URL) ?>/index.php">
            <span class="brand-mark" aria-hidden="true">M&amp;G</span>
            <span class="brand-copy">
                <strong>Mati Groom &amp; Glow</strong>
                <small>Style, discovered locally</small>
            </span>
        </a>
        <div class="site-nav__menu" id="publicNavMenu">
            <a href="#categories">Explore</a>
            <a href="#featured">Featured shops</a>
            <a href="#locator">Map locator</a>
            <a href="#about">About</a>
            <a class="btn btn--gold" href="<?= e($routes['login']) ?>">Sign in</a>
            <a class="btn btn-outline" href="<?= e($routes['register']) ?>">Join the community</a>
        </div>
        <button
            class="site-nav__toggle"
            type="button"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="publicNavMenu"
            data-nav-toggle
        >
            <span></span><span></span><span></span>
        </button>
    </nav>
</header>

<main>
    <section class="home-hero">
        <div class="home-hero__inner">
            <div class="home-hero__copy">
                <p class="eyebrow">MATI CITY · DAVAO ORIENTAL</p>
                <h1>Mati Groom <span>&amp; Glow</span></h1>
                <p class="home-hero__subtitle">Find Your Style. Discover Your Local Grooming &amp; Beauty Spot.</p>
                <form
                    class="home-search"
                    id="homeSearchForm"
                    data-api-url="<?= e(BASE_URL) ?>/api/shops.php"
                    data-external-api-url="<?= e(BASE_URL) ?>/api/overpass-shops.php"
                    data-base-url="<?= e(BASE_URL) ?>"
                    data-sign-in-url="<?= e($routes['login']) ?>"
                    data-details-url="<?= e(PROJECT_URL) ?>/resources/views/customer/shop-details.php?id="
                >
                    <label class="home-search__field" for="homeSearch">
                        <span aria-hidden="true">⌕</span>
                        <input id="homeSearch" name="search" type="search" maxlength="100"
                               placeholder="Search a shop, street, or barangay"
                               autocomplete="off">
                    </label>
                    <button class="btn btn--gold" type="submit">Find a shop</button>
                </form>
                <p class="home-status" id="homeSearchStatus" role="status" aria-live="polite">
                    Search approved shop listings. The map also shows separate OpenStreetMap places.
                </p>
            </div>
            <div class="home-hero__visual">
                <div class="home-hero__photo">
                    <img
                        src="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&amp;fit=crop&amp;w=1400&amp;q=85"
                        alt="Barber at work in a professional grooming studio"
                        fetchpriority="high"
                    >
                </div>
                <div class="hero-note">
                    <strong>Good style, close by.</strong>
                    <span>Editorial salon imagery · Explore verified local listings below.</span>
                </div>
            </div>
        </div>
    </section>

    <section class="home-section home-section--paper" id="categories">
        <div class="section-inner">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">EXPLORE YOUR WAY</p>
                    <h2>Find the right chair</h2>
                </div>
                <p>Browse grooming and beauty categories, then compare approved listings and the details their owners provide.</p>
            </div>
            <div class="category-grid">
                <button class="category-card category-card--barber" type="button" data-home-category="1">
                    <span class="category-card__content">
                        <small>Editorial image · classic craft</small>
                        <strong>Barbershops</strong>
                        <span>Explore verified barber listings in Mati City.</span>
                    </span>
                    <span class="category-card__arrow" aria-hidden="true">↗</span>
                </button>
                <button class="category-card category-card--salon" type="button" data-home-category="2">
                    <span class="category-card__content">
                        <small>Editorial image · care and color</small>
                        <strong>Salons</strong>
                        <span>Find a salon using real owner-submitted details.</span>
                    </span>
                    <span class="category-card__arrow" aria-hidden="true">↗</span>
                </button>
            </div>
        </div>
    </section>

    <section class="featured-section" id="featured">
        <div class="section-inner">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">LOCAL AND APPROVED</p>
                    <h2>Featured shops</h2>
                </div>
                <div class="featured-tools">
                    <label class="muted" for="homeCategoryFilter">Filter by</label>
                    <select id="homeCategoryFilter" aria-label="Filter featured shops by category">
                        <option value="">All categories</option>
                        <option value="1">Barbershops</option>
                        <option value="2">Salons</option>
                    </select>
                </div>
            </div>
            <div class="featured-grid" id="homeShopList" aria-live="polite">
                <p class="home-empty">Loading approved local listings…</p>
            </div>
            <p class="home-status" id="homeListingStatus" role="status" aria-live="polite"></p>
        </div>
    </section>

    <section class="home-section home-section--paper" id="locator">
        <div class="section-inner">
            <div class="locator-panel">
                <div class="locator-panel__copy">
                    <p class="eyebrow">FIND YOUR WAY</p>
                    <h2>Local places, on the map</h2>
                    <p>The map combines approved, in-boundary shops with OpenStreetMap barbershop and salon places. External listings are separate and may be incomplete.</p>
                    <a class="btn" href="<?= e($routes['login']) ?>">Sign in to explore the map</a>
                </div>
                <div class="locator-map">
                    <div id="homeMap" aria-label="Map of registered and external barbershops and salons in Mati City"></div>
                    <div class="locator-empty" id="homeMapFallback" role="status" aria-live="polite">
                        <p>Loading the Mati City map…</p>
                    </div>
                    <p class="map-status" id="homeMapStatus" role="status" aria-live="polite">Loading external OpenStreetMap places…</p>
                    <div class="map-legend" aria-label="Map legend">
                        <strong>Map legend</strong>
                        <span><i class="map-legend__swatch map-legend__swatch--barbershop" aria-hidden="true"></i> Brown = External Barbershop</span>
                        <span><i class="map-legend__swatch map-legend__swatch--salon" aria-hidden="true"></i> Cream = External Salon</span>
                        <span><i class="map-legend__swatch map-legend__swatch--barbershop map-legend__swatch--registered" aria-hidden="true"></i> Highlighted brown = Registered Barbershop</span>
                        <span><i class="map-legend__swatch map-legend__swatch--salon map-legend__swatch--registered" aria-hidden="true"></i> Highlighted cream = Registered Salon</span>
                    </div>
                    <p class="map-attribution">
                        Boundary: geoBoundaries, sourced from NAMRIA, PSA, and OCHA Philippines (2020), CC BY 3.0 IGO.
                        Map tiles and external place data: © OpenStreetMap contributors, ODbL 1.0.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="home-section" id="about">
        <div class="section-inner about-grid">
            <div class="about-mark" aria-hidden="true">M&amp;G</div>
            <div class="about-copy">
                <p class="eyebrow">ABOUT MATI GROOM &amp; GLOW</p>
                <h2>A thoughtful way to discover local style</h2>
                <p>Mati Groom &amp; Glow helps customers discover barbershops and salons around Mati City. Owners submit their own business information, and listings are reviewed before they appear publicly.</p>
                <p>Shop photos, hours, services, prices, contact details, and map locations are shown only when provided. We do not invent business listings or details.</p>
                <a class="btn btn-outline" href="<?= e($routes['register']) ?>">Create your account</a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../resources/views/partials/footer.php'; ?>
<script>
window.matiCityMapConfig = <?= json_encode(
    $mapConfig,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
) ?>;
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/map-markers.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/map-markers.js') ?>" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
