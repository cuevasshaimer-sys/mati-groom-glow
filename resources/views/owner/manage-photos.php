<?php
require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/OwnerMiddleware.php';
require_once __DIR__ . '/../../../app/Models/ShopImage.php';
require_once __DIR__ . '/../../../app/Services/UploadService.php';

OwnerMiddleware::check();

$shopId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$check = $pdo->prepare(
    "SELECT id FROM shops WHERE id = ? AND owner_id = ?"
);
$check->execute([$shopId, $_SESSION['user_id']]);

if (!$check->fetch()) {
    http_response_code(403);
    exit('Shop access denied.');
}

$imageModel = new ShopImage($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $action = (string) ($_POST['action'] ?? 'upload');

    if ($action === 'delete') {
        $imageId = filter_var($_POST['image_id'] ?? null, FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare(
            'SELECT image_path FROM shop_images WHERE id = ? AND shop_id = ?'
        );
        $stmt->execute([$imageId, $shopId]);
        $image = $stmt->fetch();

        if (!$image) {
            http_response_code(404);
            $message = 'Photo not found.';
        } else {
            $delete = $pdo->prepare(
                'DELETE FROM shop_images WHERE id = ? AND shop_id = ?'
            );
            $delete->execute([$imageId, $shopId]);
            $uploadDirectory = __DIR__ . '/../../../public/uploads/shops/';
            $file = $uploadDirectory . basename($image['image_path']);

            if (is_file($file) && !unlink($file)) {
                error_log('Unable to remove uploaded shop photo: ' . $file);
            }

            header('Location: manage-photos.php?id=' . (int) $shopId . '&updated=1');
            exit;
        }
    } elseif (isset($_FILES['photo'])) {
        $path = null;

        try {
            $path = UploadService::uploadShopImage($_FILES['photo']);
            $imageModel->create((int) $shopId, $path);
            header('Location: manage-photos.php?id=' . (int) $shopId . '&updated=1');
            exit;
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
        } catch (PDOException $e) {
            if ($path !== null) {
                $file = __DIR__ . '/../../../public/' . $path;
                if (is_file($file)) {
                    unlink($file);
                }
            }
            error_log('Unable to save shop photo record: ' . $e->getMessage());
            $message = 'Unable to save the uploaded photo.';
        }
    }
}

$images = $imageModel->getByShop($shopId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage shop photos - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>

<main class="dashboard">
<h1>Manage shop photos</h1>

<?php if ($message): ?>
    <p class="alert error"><?= e($message) ?></p>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?><p class="alert success">Photos updated.</p><?php endif; ?>

<form class="card" method="post" enctype="multipart/form-data"
      action="manage-photos.php?id=<?= (int) $shopId ?>">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label for="photo">Choose a JPG, PNG, or WEBP image (maximum 5 MB)</label>
    <input type="file" name="photo"
        id="photo" accept="image/jpeg,image/png,image/webp" required>
    <button type="submit" name="action" value="upload">Upload photo</button>
</form>

<h2>Uploaded photos</h2>

<?php foreach ($images as $image): ?>
    <article class="shop-card">
        <img
            class="shop-photo"
            src="<?= e(BASE_URL . '/' . $image['image_path']) ?>"
            alt="Shop photo"
        >
        <form class="confirm-delete" method="post"
              action="manage-photos.php?id=<?= (int) $shopId ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
            <button type="submit" class="btn-danger">Delete photo</button>
        </form>
    </article>
<?php endforeach; ?>

<?php if (!$images): ?><p class="empty-state">No photos uploaded yet.</p><?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
