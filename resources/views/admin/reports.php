<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AdminMiddleware.php';

AdminMiddleware::check();

$categories = $pdo->query(
    "SELECT categories.name, COUNT(shops.id) AS total
     FROM categories
     LEFT JOIN shops ON categories.id = shops.category_id
     GROUP BY categories.id, categories.name
     ORDER BY categories.name"
)->fetchAll();
$reviews = $pdo->query(
    'SELECT COUNT(*) AS total_reviews, AVG(rating) AS average_rating
     FROM reviews'
)->fetch();
$users = $pdo->query(
    'SELECT role, COUNT(*) AS total FROM users GROUP BY role ORDER BY role'
)->fetchAll();
$shopStatuses = $pdo->query(
    'SELECT status, COUNT(*) AS total FROM shops GROUP BY status ORDER BY status'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <h1>System reports</h1>
    <section class="shop-list">
        <article class="card">
            <h2>Shops by category</h2>
            <?php foreach ($categories as $category): ?>
                <p><?= e($category['name']) ?>: <?= (int) $category['total'] ?> shops</p>
            <?php endforeach; ?>
        </article>
        <article class="card">
            <h2>Shop submission status</h2>
            <?php foreach ($shopStatuses as $status): ?>
                <p><?= e(ucfirst($status['status'])) ?>: <?= (int) $status['total'] ?></p>
            <?php endforeach; ?>
            <?php if (!$shopStatuses): ?><p>No shop listings yet.</p><?php endif; ?>
        </article>
        <article class="card">
            <h2>Accounts</h2>
            <?php foreach ($users as $user): ?>
                <p><?= e(ucfirst($user['role'])) ?>: <?= (int) $user['total'] ?></p>
            <?php endforeach; ?>
        </article>
        <article class="card">
            <h2>Reviews</h2>
            <p>Total: <?= (int) $reviews['total_reviews'] ?></p>
            <p>Average rating:
                <?= $reviews['average_rating'] !== null
                    ? number_format((float) $reviews['average_rating'], 2) . '/5'
                    : 'No ratings yet' ?>
            </p>
        </article>
    </section>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
