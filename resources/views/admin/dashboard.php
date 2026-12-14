<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AdminMiddleware.php';

AdminMiddleware::check();

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalShops = (int) $pdo->query('SELECT COUNT(*) FROM shops')->fetchColumn();
$pendingShops = (int) $pdo->query(
    "SELECT COUNT(*) FROM shops WHERE status = 'pending'"
)->fetchColumn();
$approvedShops = (int) $pdo->query(
    "SELECT COUNT(*) FROM shops WHERE status = 'approved'"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin dashboard - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Welcome, <?= e($_SESSION['user_name'] ?? 'Administrator') ?></h1>
    <section class="stats">
        <article class="stat-card"><p>Total accounts</p><h2><?= $totalUsers ?></h2></article>
        <article class="stat-card"><p>Total shops</p><h2><?= $totalShops ?></h2></article>
        <article class="stat-card"><p>Pending review</p><h2><?= $pendingShops ?></h2></article>
        <article class="stat-card"><p>Approved listings</p><h2><?= $approvedShops ?></h2></article>
    </section>
    <section class="card">
        <p class="eyebrow">SHOP MODERATION</p>
        <h2>Pending Shops</h2>
        <p><?= $pendingShops ?> shop<?= $pendingShops === 1 ? '' : 's' ?> waiting for review.</p>
        <a class="btn" href="<?= e(PROJECT_URL) ?>/resources/views/admin/pending-shops.php">
            Review pending shops
        </a>
    </section>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
