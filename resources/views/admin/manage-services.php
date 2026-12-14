<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Service.php';
require_once __DIR__ . '/../../../app/Controllers/ServiceController.php';

AdminMiddleware::check();
$serviceModel = new Service($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $action = (string) ($_POST['action'] ?? '');
    $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$serviceId || $serviceId < 1) {
        $message = 'Choose a valid service.';
    } elseif ($action === 'delete') {
        $check = $pdo->prepare('SELECT id FROM services WHERE id = ?');
        $check->execute([$serviceId]);
        if (!$check->fetch()) {
            $message = 'Service not found.';
        } else {
            $serviceModel->delete($serviceId);
            header('Location: manage-services.php?updated=1');
            exit;
        }
    } elseif ($action === 'update') {
        $data = ServiceController::validateInput($_POST);
        if (!is_array($data)) {
            $message = $data;
        } else {
            $check = $pdo->prepare('SELECT id FROM services WHERE id = ?');
            $check->execute([$serviceId]);
            if (!$check->fetch()) {
                $message = 'Service not found.';
            } elseif ($serviceModel->update($serviceId, $data)) {
                header('Location: manage-services.php?updated=1');
                exit;
            } else {
                $message = 'Unable to update this service.';
            }
        }
    } else {
        http_response_code(400);
        $message = 'Invalid service action.';
    }
}

$services = $serviceModel->getAll();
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
    <h1>Manage shop services</h1>
    <?php if (isset($_GET['updated'])): ?><p class="alert success">Service changes saved.</p><?php endif; ?>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>
    <?php foreach ($services as $service): ?>
        <article class="card">
            <p class="eyebrow"><?= e($service['shop_name']) ?> · <?= e(ucfirst($service['shop_status'])) ?></p>
            <form method="post" action="manage-services.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                <input type="hidden" name="action" value="update">
                <label for="service_name_<?= (int) $service['id'] ?>">Service</label>
                <input id="service_name_<?= (int) $service['id'] ?>" name="service_name"
                       maxlength="150" value="<?= e($service['service_name']) ?>" required>
                <label for="description_<?= (int) $service['id'] ?>">Description</label>
                <textarea id="description_<?= (int) $service['id'] ?>" name="description"
                          maxlength="5000"><?= e($service['description'] ?? '') ?></textarea>
                <label for="price_<?= (int) $service['id'] ?>">Price (₱)</label>
                <input id="price_<?= (int) $service['id'] ?>" type="number" name="price"
                       min="0" max="99999999.99" step="0.01" value="<?= e($service['price']) ?>" required>
                <label for="duration_<?= (int) $service['id'] ?>">Duration in minutes</label>
                <input id="duration_<?= (int) $service['id'] ?>" type="number" name="duration_minutes"
                       min="1" max="1440" value="<?= (int) $service['duration_minutes'] ?>" required>
                <button type="submit">Save service</button>
            </form>
            <form class="confirm-delete" method="post" action="manage-services.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button class="btn-danger" type="submit">Delete service</button>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if (!$services): ?><p class="empty-state">No services are listed yet.</p><?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
