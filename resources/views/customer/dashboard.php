<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';
require_once __DIR__ . '/../../../app/Models/Category.php';

AuthMiddleware::requireRole('customer');

$search = trim((string) ($_GET['search'] ?? ''));
$categoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
$filters = [
    'search' => substr($search, 0, 100),
    'category_id' => $categoryId,
];
$shops = (new Shop($pdo))->getApproved($filters);
$categories = (new Category($pdo))->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Find a shop - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <div class="page-heading">
        <div>
            <p class="eyebrow">CUSTOMER</p>
            <h1>Find your next favourite</h1>
            <p>Welcome, <?= e($_SESSION['user_name'] ?? 'Customer') ?>. Explore approved grooming and beauty spots around Mati City.</p>
        </div>
        <a class="btn btn-outline" href="<?= e(PROJECT_URL) ?>/resources/views/customer/map.php">Explore the map</a>
    </div>

    <form class="filters" method="get" action="dashboard.php">
        <div>
            <label for="shopSearch">Search shops</label>
            <input id="shopSearch" name="search" value="<?= e($search) ?>"
                   maxlength="100" placeholder="Shop name, address, or barangay">
        </div>
        <div>
            <label for="categoryFilter">Category</label>
            <select id="categoryFilter" name="category_id">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"
                        <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Search</button>
    </form>

    <section class="shop-list" aria-label="Approved shops">
        <?php foreach ($shops as $shop): ?>
            <article class="shop-card shop-card--listing" data-shop data-category="<?= (int) $shop['category_id'] ?>">
                <div class="shop-card__media">
                    <?php if (!empty($shop['image_path'])): ?>
                        <img src="<?= e(BASE_URL . '/' . $shop['image_path']) ?>"
                             alt="<?= e($shop['shop_name']) ?> shop photo" loading="lazy">
                    <?php else: ?>
                        <div class="photo-placeholder">
                            <div>
                                <span class="photo-placeholder__mark">M&amp;G</span>
                                <small>Shop photo not provided</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="shop-card__body">
                    <p class="eyebrow"><?= e($shop['category_name']) ?></p>
                    <h2><?= e($shop['shop_name']) ?></h2>
                    <p><?= e($shop['address']) ?><?= !empty($shop['barangay']) ? ', ' . e($shop['barangay']) : '' ?></p>
                    <?php if ($shop['starting_price'] !== null): ?>
                        <p class="shop-card__price">Services from ₱<?= number_format((float) $shop['starting_price'], 2) ?></p>
                    <?php endif; ?>
                    <p class="meta">Phone: <?= e($shop['phone'] ?: 'Not provided') ?></p>
                    <p class="meta">
                        Hours: <?= e($shop['opening_time'] ?: 'Not listed') ?>
                        – <?= e($shop['closing_time'] ?: 'Not listed') ?>
                        · Capacity: <?= (int) $shop['capacity'] ?>
                    </p>
                    <div class="actions">
                        <a class="btn" href="<?= e(PROJECT_URL) ?>/resources/views/customer/shop-details.php?id=<?= (int) $shop['id'] ?>">View details</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>

        <?php if (!$shops): ?>
            <p class="empty-state">No approved shops match your search yet.</p>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
