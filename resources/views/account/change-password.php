<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../app/Models/User.php';

AuthMiddleware::check();
$message = '';
$isSuccess = isset($_GET['updated']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $result = (new User($pdo))->changePassword(
        (int) $_SESSION['user_id'],
        $_POST['current_password'] ?? null,
        $_POST['new_password'] ?? null,
        $_POST['password_confirmation'] ?? null
    );

    if ($result === true) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        csrf_token();
        header('Location: change-password.php?updated=1');
        exit;
    }

    $message = is_string($result)
        ? $result
        : 'Unable to update your password. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change password - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <p class="eyebrow">ACCOUNT SECURITY</p>
    <h1>Change password</h1>
    <p>Choose a new password you do not use elsewhere.</p>

    <?php if ($isSuccess): ?>
        <p class="alert success" role="status">Your password has been updated.</p>
    <?php endif; ?>
    <?php if ($message !== ''): ?>
        <p class="alert error" role="alert"><?= e($message) ?></p>
    <?php endif; ?>

    <form class="card password-form" method="post" action="change-password.php">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

        <label for="current_password">Current password</label>
        <div class="password-field">
            <input id="current_password" type="password" name="current_password"
                   autocomplete="current-password" data-password-label="current password" required>
            <button class="password-toggle" type="button" aria-controls="current_password"
                    aria-label="Show current password" aria-pressed="false" data-password-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                    <path class="password-toggle__slash" d="m3 3 18 18"></path>
                </svg>
            </button>
        </div>

        <label for="new_password">New password</label>
        <div class="password-field">
            <input id="new_password" type="password" name="new_password"
                   minlength="8" maxlength="4096" autocomplete="new-password"
                   data-password-label="new password" required>
            <button class="password-toggle" type="button" aria-controls="new_password"
                    aria-label="Show new password" aria-pressed="false" data-password-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                    <path class="password-toggle__slash" d="m3 3 18 18"></path>
                </svg>
            </button>
        </div>

        <label for="password_confirmation">Confirm new password</label>
        <div class="password-field">
            <input id="password_confirmation" type="password" name="password_confirmation"
                   minlength="8" maxlength="4096" autocomplete="new-password"
                   data-password-label="password confirmation" required>
            <button class="password-toggle" type="button" aria-controls="password_confirmation"
                    aria-label="Show password confirmation" aria-pressed="false" data-password-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                    <path class="password-toggle__slash" d="m3 3 18 18"></path>
                </svg>
            </button>
        </div>

        <button type="submit">Update password</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
