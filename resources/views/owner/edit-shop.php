<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/OwnerMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';
require_once __DIR__ . '/../../../app/Patterns/Creational/ShopFactory.php';

OwnerMiddleware::check();
$model = new Shop($pdo);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$shop = $id && $id > 0 ? $model->findById($id) : false;

if (!$shop || (int) $shop['owner_id'] !== (int) $_SESSION['user_id']) {
    http_response_code(404);
    exit('Shop not found.');
}

$message = '';
$type = (int) $shop['category_id'] === 1 ? 'barbershop' : 'salon';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $type = (string) ($_POST['type'] ?? '');

    try {
        $data = ShopFactory::createShop($type, $_POST);
        if ($model->update((int) $id, (int) $_SESSION['user_id'], $data)) {
            header('Location: dashboard.php?updated=1');
            exit;
        }

        $message = 'Unable to update this shop.';
    } catch (InvalidArgumentException $e) {
        $message = $e->getMessage();
    }

    $shop = array_merge($shop, $_POST, [
        'shop_name' => $_POST['shop_name'] ?? $shop['shop_name'],
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit shop - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <h1>Edit <?= e($shop['shop_name']) ?></h1>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>
    <form class="card" method="post" action="edit-shop.php?id=<?= (int) $id ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label for="shop_name">Shop name</label>
        <input id="shop_name" name="shop_name" maxlength="150" value="<?= e($shop['shop_name']) ?>" required>
        <label for="type">Shop category</label>
        <select id="type" name="type" required>
            <option value="barbershop" <?= $type === 'barbershop' ? 'selected' : '' ?>>Barbershop</option>
            <option value="salon" <?= $type === 'salon' ? 'selected' : '' ?>>Salon</option>
        </select>
        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="5000"><?= e($shop['description'] ?? '') ?></textarea>
        <label for="address">Address</label>
        <input id="address" name="address" maxlength="255" value="<?= e($shop['address']) ?>" required>
        <label for="barangay">Barangay</label>
        <input id="barangay" name="barangay" maxlength="100" value="<?= e($shop['barangay'] ?? '') ?>">
        <label for="phone">Phone</label>
        <input id="phone" name="phone" maxlength="30" value="<?= e($shop['phone'] ?? '') ?>">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" maxlength="150" value="<?= e($shop['email'] ?? '') ?>">
        <label for="opening_time">Opening time</label>
        <input id="opening_time" name="opening_time" type="time" value="<?= e($shop['opening_time'] ?? '') ?>">
        <label for="closing_time">Closing time</label>
        <input id="closing_time" name="closing_time" type="time" value="<?= e($shop['closing_time'] ?? '') ?>">
        <label for="capacity">Customer capacity</label>
        <input id="capacity" name="capacity" type="number" min="0" value="<?= (int) $shop['capacity'] ?>">
        <label for="latitude">Latitude</label>
        <input id="latitude" name="latitude" type="number" min="-90" max="90" step="any" value="<?= e($shop['latitude'] ?? '') ?>">
        <label for="longitude">Longitude</label>
        <input id="longitude" name="longitude" type="number" min="-180" max="180" step="any" value="<?= e($shop['longitude'] ?? '') ?>">
        <p>Click the map to set or correct this shop's location. Existing coordinates are shown as a marker.</p>
        <div class="location-picker-map" data-location-picker role="application"
             aria-label="Set or change the shop's map location"></div>
        <p class="location-picker-status" data-location-picker-status role="status" aria-live="polite"></p>
        <button type="submit">Save changes</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
