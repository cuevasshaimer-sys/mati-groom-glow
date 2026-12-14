<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';
require_once __DIR__ . '/../../../app/Services/NotificationService.php';
require_once __DIR__ . '/../../../app/Patterns/Behavioral/ShopStatusLogger.php';

AdminMiddleware::check();
$shopModel = new Shop($pdo);
$shopModel->attachObserver(new ShopStatusLogger());
$notification = new NotificationService($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $id = filter_var($_POST['shop_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if (!$id || $id < 1 || !is_string($status) || !in_array($status, ['approved', 'rejected'], true)) {
        $message = 'Choose a valid pending shop and action.';
    } else {
        $shop = $shopModel->findById($id);
        if (!$shop || $shop['status'] !== 'pending') {
            $message = 'This shop is no longer pending review.';
        } else {
            try {
                if ($shopModel->updatePendingStatus($id, $status)) {
                    try {
                        $notification->send(
                            (int) $shop['owner_id'],
                            'Your shop ' . $shop['shop_name'] . ' has been ' . $status . '.'
                        );
                        header('Location: pending-shops.php?updated=1');
                        exit;
                    } catch (PDOException $e) {
                        error_log('Shop status notification failed: ' . $e->getMessage());
                        $message = 'Shop status changed, but the owner notification could not be saved.';
                    }
                }

                if ($message === '') {
                    $message = 'This shop is no longer pending review.';
                }
            } catch (RuntimeException $e) {
                error_log('Shop status observer failed: ' . $e->getMessage());
                $message = 'Status changed, but the activity log could not be written. Check the application log.';
            } catch (PDOException $e) {
                error_log('Shop moderation failed: ' . $e->getMessage());
                $message = 'Unable to complete shop moderation.';
            }
        }
    }
}

$shops = $pdo->query(
    "SELECT shops.*, shops.name AS shop_name,
            categories.name AS category_name,
            users.name AS owner_name
     FROM shops
     JOIN categories ON shops.category_id = categories.id
     JOIN users ON shops.owner_id = users.id
     WHERE shops.status = 'pending'
     ORDER BY shops.created_at DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pending shops - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <h1>Pending shop applications</h1>
    <?php if (isset($_GET['updated'])): ?><p class="alert success">Shop decision saved.</p><?php endif; ?>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>

    <?php foreach ($shops as $shop): ?>
        <article class="shop-card">
            <p class="eyebrow"><?= e($shop['category_name']) ?></p>
            <h2><?= e($shop['shop_name']) ?></h2>
            <p><?= e($shop['description'] ?? '') ?></p>
            <p><strong>Owner:</strong> <?= e($shop['owner_name']) ?></p>
            <p><strong>Address:</strong> <?= e($shop['address']) ?><?= $shop['barangay'] ? ', ' . e($shop['barangay']) : '' ?></p>
            <p><strong>Contact:</strong> <?= e($shop['phone'] ?: 'Not provided') ?> · <?= e($shop['email'] ?: 'Not provided') ?></p>
            <?php if ($shop['latitude'] !== null && $shop['longitude'] !== null): ?>
                <p>Coordinates: <?= e($shop['latitude']) ?>, <?= e($shop['longitude']) ?></p>
            <?php endif; ?>
            <form class="inline-form" method="post" action="pending-shops.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
                <button type="submit" name="status" value="approved">Approve</button>
                <button type="submit" name="status" value="rejected" class="btn-danger">Reject</button>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if (!$shops): ?><p class="empty-state">No shops are waiting for review.</p><?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
