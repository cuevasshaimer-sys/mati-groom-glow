<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../app/Models/Shop.php';
require_once __DIR__ . '/../../../app/Models/Service.php';
require_once __DIR__ . '/../../../app/Models/ShopImage.php';
require_once __DIR__ . '/../../../app/Models/Review.php';

AuthMiddleware::requireRole('customer');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$shopModel = new Shop($pdo);
$shop = $id && $id > 0 ? $shopModel->findById($id) : false;

if (!$shop || $shop['status'] !== 'approved') {
    http_response_code(404);
    exit('Shop not found.');
}

$message = '';
$reviewModel = new Review($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $action = $_POST['action'] ?? 'create';
    if (!is_string($action)) {
        http_response_code(400);
        exit('Invalid review action.');
    }

    $reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);

    if ($action === 'delete') {
        if (!$reviewId || !$reviewModel->delete($reviewId, (int) $_SESSION['user_id'])) {
            http_response_code(404);
            $message = 'Review not found or access denied.';
        } else {
            header('Location: shop-details.php?id=' . (int) $id . '&review=deleted');
            exit;
        }
    } else {
        $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
        $commentValue = $_POST['comment'] ?? '';

        if (
            $rating === false || $rating < 1 || $rating > 5
            || !is_string($commentValue) || strlen($commentValue) > 5000
        ) {
            $message = 'Choose a rating from 1 to 5 and keep your review under 5,000 characters.';
        } elseif ($action === 'update') {
            $comment = trim($commentValue);
            if (!$reviewId || !$reviewModel->update(
                $reviewId,
                (int) $_SESSION['user_id'],
                $rating,
                $comment
            )) {
                http_response_code(404);
                $message = 'Review not found or access denied.';
            } else {
                header('Location: shop-details.php?id=' . (int) $id . '&review=updated');
                exit;
            }
        } elseif ($action === 'create') {
            $comment = trim($commentValue);
            $reviewModel->create(
                (int) $id,
                (int) $_SESSION['user_id'],
                $rating,
                $comment ?: null
            );
            header('Location: shop-details.php?id=' . (int) $id . '&review=created');
            exit;
        } else {
            http_response_code(400);
            $message = 'Invalid review action.';
        }
    }
}

$services = (new Service($pdo))->getByShop($id);
$images = (new ShopImage($pdo))->getByShop($id);
$reviews = $reviewModel->getByShop($id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($shop['shop_name']) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <p class="eyebrow"><?= e($shop['category_name']) ?></p>
    <h1><?= e($shop['shop_name']) ?></h1>
    <p><?= e($shop['description'] ?: 'No description provided.') ?></p>
    <div class="card">
        <p><strong>Address:</strong> <?= e($shop['address']) ?><?= $shop['barangay'] ? ', ' . e($shop['barangay']) : '' ?></p>
        <p><strong>Phone:</strong> <?= e($shop['phone'] ?: 'Not provided') ?></p>
        <p><strong>Email:</strong> <?= e($shop['email'] ?: 'Not provided') ?></p>
        <p><strong>Hours:</strong> <?= e($shop['opening_time'] ?: 'Not listed') ?> – <?= e($shop['closing_time'] ?: 'Not listed') ?></p>
        <p><strong>Capacity:</strong> <?= (int) $shop['capacity'] ?></p>
        <?php if ($shop['latitude'] !== null && $shop['longitude'] !== null): ?>
            <a href="https://www.openstreetmap.org/?mlat=<?= rawurlencode((string) $shop['latitude']) ?>&amp;mlon=<?= rawurlencode((string) $shop['longitude']) ?>#map=17/<?= rawurlencode((string) $shop['latitude']) ?>/<?= rawurlencode((string) $shop['longitude']) ?>"
               target="_blank" rel="noopener noreferrer">Open location in OpenStreetMap</a>
        <?php endif; ?>
    </div>

    <h2>Shop photos</h2>
    <?php if ($images): ?>
        <div class="shop-list">
            <?php foreach ($images as $image): ?>
                <img class="shop-photo"
                     src="<?= e(BASE_URL . '/' . $image['image_path']) ?>"
                     alt="<?= e($shop['shop_name']) ?> photo" loading="lazy">
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty-state">No photos have been added.</p>
    <?php endif; ?>

    <h2>Services and prices</h2>
    <?php if ($services): ?>
        <div class="shop-list">
            <?php foreach ($services as $service): ?>
                <article class="shop-card">
                    <h3><?= e($service['service_name']) ?></h3>
                    <p><?= e($service['description'] ?: 'No description provided.') ?></p>
                    <p><strong>₱<?= number_format((float) $service['price'], 2) ?></strong>
                       · <?= (int) $service['duration_minutes'] ?> minutes</p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty-state">No services or prices have been listed yet.</p>
    <?php endif; ?>

    <h2>Customer reviews</h2>
    <?php if (isset($_GET['review']) && in_array($_GET['review'], ['created', 'updated', 'deleted'], true)): ?>
        <p class="alert success">Your review was <?= e($_GET['review']) ?>.</p>
    <?php endif; ?>
    <?php if ($message !== ''): ?>
        <p class="alert error"><?= e($message) ?></p>
    <?php endif; ?>
    <?php foreach ($reviews as $review): ?>
        <article class="shop-card">
            <strong><?= e($review['name']) ?></strong>
            <p><?= (int) $review['rating'] ?>/5</p>
            <p><?= e($review['comment'] ?? '') ?></p>
            <?php if ((int) $review['user_id'] === (int) $_SESSION['user_id']): ?>
                <form method="post" action="shop-details.php?id=<?= (int) $id ?>">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                    <label for="rating_<?= (int) $review['id'] ?>">Update rating</label>
                    <select id="rating_<?= (int) $review['id'] ?>" name="rating" required>
                        <?php for ($value = 5; $value >= 1; $value--): ?>
                            <option value="<?= $value ?>" <?= (int) $review['rating'] === $value ? 'selected' : '' ?>><?= $value ?>/5</option>
                        <?php endfor; ?>
                    </select>
                    <label for="comment_<?= (int) $review['id'] ?>">Update comment</label>
                    <textarea id="comment_<?= (int) $review['id'] ?>" name="comment" maxlength="5000"><?= e($review['comment'] ?? '') ?></textarea>
                    <button type="submit">Save review</button>
                </form>
                <form class="confirm-delete" method="post" action="shop-details.php?id=<?= (int) $id ?>">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                    <button class="btn-danger" type="submit">Delete review</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if (!$reviews): ?>
        <p class="empty-state">No customer reviews yet.</p>
    <?php endif; ?>

    <form class="card" method="post" action="shop-details.php?id=<?= (int) $id ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <h3>Leave a review</h3>
        <label for="rating">Rating</label>
        <select id="rating" name="rating" required>
            <option value="">Choose rating</option>
            <?php for ($value = 5; $value >= 1; $value--): ?>
                <option value="<?= $value ?>"><?= $value ?>/5</option>
            <?php endfor; ?>
        </select>
        <label for="comment">Comment <span class="muted">(optional)</span></label>
        <textarea id="comment" name="comment" maxlength="5000"></textarea>
        <button type="submit">Submit review</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
