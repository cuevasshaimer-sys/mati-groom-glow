<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/OwnerMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Service.php';
require_once __DIR__ . '/../../../app/Controllers/ServiceController.php';

OwnerMiddleware::check();
$shopId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$shopCheck = $pdo->prepare(
    'SELECT id, name FROM shops WHERE id = ? AND owner_id = ?'
);
$shopCheck->execute([$shopId, (int) $_SESSION['user_id']]);
$shop = $shopCheck->fetch();

if (!$shop) {
    http_response_code(404);
    exit('Shop not found.');
}

$serviceModel = new Service($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$serviceId || !$serviceModel->deleteOwned($serviceId, (int) $_SESSION['user_id'])) {
            $message = 'Service not found or access denied.';
        } else {
            header('Location: manage-services.php?id=' . (int) $shopId . '&updated=1');
            exit;
        }
    } else {
        $serviceData = ServiceController::validateInput($_POST);
        if (!is_array($serviceData)) {
            $message = $serviceData;
        } elseif ($action === 'create') {
            $serviceData['shop_id'] = (int) $shopId;
            $serviceModel->create($serviceData);
            header('Location: manage-services.php?id=' . (int) $shopId . '&updated=1');
            exit;
        } elseif ($action === 'update') {
            $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
            if (
                !$serviceId
                || !$serviceModel->updateOwned(
                    $serviceId,
                    (int) $_SESSION['user_id'],
                    $serviceData
                )
            ) {
                $message = 'Service not found or access denied.';
            } else {
                header('Location: manage-services.php?id=' . (int) $shopId . '&updated=1');
                exit;
            }
        } else {
            http_response_code(400);
            $message = 'Invalid service action.';
        }
    }
}

$services = $serviceModel->getByShop((int) $shopId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage services - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <h1>Services · <?= e($shop['name']) ?></h1>
    <?php if (isset($_GET['updated'])): ?><p class="alert success">Services updated.</p><?php endif; ?>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>

    <form class="card" method="post" action="manage-services.php?id=<?= (int) $shopId ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <h2>Add service</h2>
        <label for="new_service_name">Service name</label>
        <input id="new_service_name" name="service_name" maxlength="150" required>
        <label for="new_description">Description</label>
        <textarea id="new_description" name="description" maxlength="5000"></textarea>
        <label for="new_price">Price (₱)</label>
        <input id="new_price" type="number" name="price" min="0" max="99999999.99" step="0.01" required>
        <label for="new_duration">Duration in minutes</label>
        <input id="new_duration" type="number" name="duration_minutes" min="1" max="1440" value="30" required>
        <button type="submit">Add service</button>
    </form>

    <h2>Existing services</h2>
    <?php foreach ($services as $service): ?>
        <article class="card">
        <form method="post" action="manage-services.php?id=<?= (int) $shopId ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
            <input type="hidden" name="action" value="update">
            <label for="service_name_<?= (int) $service['id'] ?>">Service name</label>
            <input id="service_name_<?= (int) $service['id'] ?>" name="service_name"
                   maxlength="150" value="<?= e($service['service_name']) ?>" required>
            <label for="description_<?= (int) $service['id'] ?>">Description</label>
            <textarea id="description_<?= (int) $service['id'] ?>" name="description" maxlength="5000"><?= e($service['description'] ?? '') ?></textarea>
            <label for="price_<?= (int) $service['id'] ?>">Price (₱)</label>
            <input id="price_<?= (int) $service['id'] ?>" type="number" name="price"
                   min="0" max="99999999.99" step="0.01" value="<?= e($service['price']) ?>" required>
            <label for="duration_<?= (int) $service['id'] ?>">Duration in minutes</label>
            <input id="duration_<?= (int) $service['id'] ?>" type="number" name="duration_minutes"
                   min="1" max="1440" value="<?= (int) $service['duration_minutes'] ?>" required>
            <button type="submit">Save service</button>
        </form>
        <form class="inline-form confirm-delete" method="post" action="manage-services.php?id=<?= (int) $shopId ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
            <input type="hidden" name="action" value="delete">
            <button class="btn-danger" type="submit">Delete service</button>
        </form>
        </article>
    <?php endforeach; ?>
    <?php if (!$services): ?><p class="empty-state">No services listed yet.</p><?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
