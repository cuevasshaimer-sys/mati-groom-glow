<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../app/Models/User.php';
require_once __DIR__ . '/../../../app/Models/Review.php';

AuthMiddleware::requireRole('customer');

$userModel = new User($pdo);
$message = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $result = $userModel->updateProfile(
        (int) $_SESSION['user_id'],
        $_POST
    );
    $isSuccess = $result === true;
    $message = $isSuccess ? 'Profile updated.' : $result;
}

$user = $userModel->findById((int) $_SESSION['user_id']);
$reviews = (new Review($pdo))->getByUser((int) $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My profile - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <p class="eyebrow">CUSTOMER ACCOUNT</p>
    <h1>My profile</h1>
    <?php if ($message !== ''): ?>
        <p class="alert <?= $isSuccess ? 'success' : 'error' ?>"><?= e($message) ?></p>
    <?php endif; ?>
    <?php if (!$user): ?>
        <p class="empty-state">This account could not be found.</p>
    <?php else: ?>
        <form class="card" method="post" action="profile.php">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <label for="name">Name</label>
            <input id="name" name="name" maxlength="100" required value="<?= e($user['name']) ?>">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" maxlength="150" required value="<?= e($user['email']) ?>">
            <label for="phone">Phone</label>
            <input id="phone" name="phone" maxlength="30" value="<?= e($user['phone'] ?? '') ?>">
            <p>Account type: <?= e(ucfirst($user['role'])) ?></p>
            <button type="submit">Save profile</button>
        </form>
    <?php endif; ?>

    <h2>My reviews</h2>
    <?php foreach ($reviews as $review): ?>
        <article class="shop-card">
            <h3><?= e($review['shop_name']) ?></h3>
            <p><?= (int) $review['rating'] ?>/5</p>
            <p><?= e($review['comment'] ?? '') ?></p>
            <a href="<?= e(PROJECT_URL) ?>/resources/views/customer/shop-details.php?id=<?= (int) $review['shop_id'] ?>">View shop and manage review</a>
        </article>
    <?php endforeach; ?>
    <?php if (!$reviews): ?><p class="empty-state">You have not submitted any reviews yet.</p><?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
