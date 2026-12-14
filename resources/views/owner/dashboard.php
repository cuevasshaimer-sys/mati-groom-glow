<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/OwnerMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';

OwnerMiddleware::check();
$shopModel = new Shop($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $id = filter_var($_POST['shop_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$id || $id < 1 || !$shopModel->deleteOwned($id, (int) $_SESSION['user_id'])) {
        http_response_code(404);
        $message = 'Shop not found or access denied.';
    } else {
        header('Location: dashboard.php?deleted=1');
        exit;
    }
}

$shops = $shopModel->getByOwner((int) $_SESSION['user_id']);
$shopCount = count($shops);
$pendingCount = count(array_filter(
    $shops,
    static fn (array $shop): bool => $shop['status'] === 'pending'
));
$approvedCount = count(array_filter(
    $shops,
    static fn (array $shop): bool => $shop['status'] === 'approved'
));
$serviceCountStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM services
     JOIN shops ON services.shop_id = shops.id
     WHERE shops.owner_id = ?'
);
$serviceCountStmt->execute([(int) $_SESSION['user_id']]);
$serviceCount = (int) $serviceCountStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Owner dashboard - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <div class="page-heading">
        <div>
            <p class="eyebrow">OWNER STUDIO</p>
            <h1>Your business, beautifully presented</h1>
            <p>Welcome, <?= e($_SESSION['user_name'] ?? 'Owner') ?>. Keep your shop details, services, and photos up to date.</p>
        </div>
        <a class="btn btn--gold" href="<?= e(PROJECT_URL) ?>/resources/views/owner/add-shop.php">Add a shop</a>
    </div>

    <section class="stats" aria-label="Shop overview">
        <article class="stat-card"><p>Your shops</p><h2><?= $shopCount ?></h2></article>
        <article class="stat-card"><p>Awaiting review</p><h2><?= $pendingCount ?></h2></article>
        <article class="stat-card"><p>Approved listings</p><h2><?= $approvedCount ?></h2></article>
        <article class="stat-card"><p>Services listed</p><h2><?= $serviceCount ?></h2></article>
    </section>

    <?php if (isset($_GET['added'])): ?><p class="alert success">Shop submitted for approval.</p><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><p class="alert success">Shop updated and submitted for review.</p><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><p class="alert success">Shop deleted.</p><?php endif; ?>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>

    <section class="shop-list">
        <?php foreach ($shops as $shop): ?>
            <article class="shop-card">
                <p class="eyebrow"><?= e($shop['category_name']) ?> · <?= e(ucfirst($shop['status'])) ?></p>
                <h2><?= e($shop['shop_name']) ?></h2>
                <p><?= e($shop['address']) ?></p>
                <div class="actions">
                    <a class="btn btn-outline" href="edit-shop.php?id=<?= (int) $shop['id'] ?>">Edit shop</a>
                    <a class="btn btn-outline" href="manage-services.php?id=<?= (int) $shop['id'] ?>">Services</a>
                    <a class="btn btn-outline" href="manage-photos.php?id=<?= (int) $shop['id'] ?>">Photos</a>
                    <form class="inline-form confirm-delete" method="post" action="dashboard.php">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
                        <button class="btn-danger" type="submit">Delete shop</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$shops): ?>
            <p class="empty-state">You have not registered a shop yet.</p>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
