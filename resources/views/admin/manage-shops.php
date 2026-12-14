<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';

AdminMiddleware::check();
$shopModel = new Shop($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $id = filter_var($_POST['shop_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !$shopModel->delete($id)) {
        $message = 'Shop not found.';
    } else {
        header('Location: manage-shops.php?deleted=1');
        exit;
    }
}

$shops = $shopModel->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage shops - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <h1>Manage all shops</h1>
    <?php if (isset($_GET['deleted'])): ?><p class="alert success">Shop deleted.</p><?php endif; ?>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Shop</th><th>Category</th><th>Owner</th><th>Address</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($shops as $shop): ?>
                <tr>
                    <td><?= e($shop['shop_name']) ?></td>
                    <td><?= e($shop['category_name']) ?></td>
                    <td><?= e($shop['owner_name']) ?></td>
                    <td><?= e($shop['address']) ?></td>
                    <td><?= e(ucfirst($shop['status'])) ?></td>
                    <td>
                        <form class="confirm-delete" method="post" action="manage-shops.php">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
                            <button class="btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
