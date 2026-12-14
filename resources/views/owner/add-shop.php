<?php
require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/OwnerMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';
require_once __DIR__ . '/../../../app/Patterns/Creational/ShopFactory.php';

OwnerMiddleware::check();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    try {
        $type = $_POST['type'] ?? '';

        $data = ShopFactory::createShop($type, $_POST);
        $data['owner_id'] = $_SESSION['user_id'];

        $shop = new Shop($pdo);

        if ($shop->create($data)) {
            header('Location: dashboard.php?added=1');
            exit;
        }

        $message = 'Unable to register shop.';
    } catch (InvalidArgumentException $e) {
        $message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register Shop</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>

<div class="dashboard">
    <h1>Register Your Shop</h1>

    <?php if ($message): ?>
        <p class="alert error"><?= e($message) ?></p>
    <?php endif; ?>

    <form class="card" method="post" action="add-shop.php">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label for="shop_name">Shop name</label>
        <input id="shop_name" name="shop_name" maxlength="150" required>

        <label for="type">Shop category</label>
        <select id="type" name="type" required>
            <option value="">Select Shop Type</option>
            <option value="barbershop">Barbershop</option>
            <option value="salon">Salon</option>
        </select>

        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="5000"></textarea>
        <label for="address">Complete address in Mati City</label>
        <input id="address" name="address" maxlength="255" required>
        <label for="barangay">Barangay</label>
        <input id="barangay" name="barangay" maxlength="100">
        <label for="phone">Contact number</label>
        <input id="phone" name="phone" maxlength="30">
        <label for="email">Shop email</label>
        <input id="email" name="email" type="email" maxlength="150">

        <label for="opening_time">Opening time</label>
        <input id="opening_time" name="opening_time" type="time">

        <label for="closing_time">Closing time</label>
        <input id="closing_time" name="closing_time" type="time">

        <label for="capacity">Maximum customer capacity</label>
        <input id="capacity" name="capacity" type="number" min="0" value="0">

        <label for="latitude">Latitude</label>
        <input id="latitude" name="latitude" type="number" min="-90" max="90" step="any">

        <label for="longitude">Longitude</label>
        <input id="longitude" name="longitude" type="number" min="-180" max="180" step="any">

        <p>Click the map to select the shop's correct location. The map does not select or submit a location until you click.</p>
        <div class="location-picker-map" data-location-picker role="application"
             aria-label="Select the shop's map location"></div>
        <p class="location-picker-status" data-location-picker-status role="status" aria-live="polite"></p>

        <button type="submit">Submit Shop for Approval</button>
    </form>

    <a href="dashboard.php">Back to Dashboard</a>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
