<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/PasswordResetService.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
}

$service = new PasswordResetService($pdo);
$tokenInput = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['token'] ?? '')
    : ($_GET['token'] ?? '');
$token = is_string($tokenInput) ? $tokenInput : '';
$message = '';
$messageType = '';
$tokenUsable = $service->isTokenUsable($token);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['password_confirmation'] ?? '';

    if (!is_string($password) || !is_string($confirmation)) {
        $message = 'Enter and confirm your new password.';
        $messageType = 'error';
    } elseif (strlen($password) < 8 || strlen($password) > 4096) {
        $message = 'Your password must be at least 8 characters.';
        $messageType = 'error';
    } elseif ($password !== $confirmation) {
        $message = 'Passwords do not match.';
        $messageType = 'error';
    } elseif ($service->resetPassword($token, $password)) {
        header('Location: login.php?reset=1');
        exit;
    } else {
        $tokenUsable = false;
        $message = 'This reset link is invalid, expired, or has already been used. Request a new one.';
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#241712">
    <title>Reset password - <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <aside class="auth-story">
        <a class="site-nav__brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">M&amp;G</span>
            <span class="brand-copy">
                <strong>Mati Groom &amp; Glow</strong>
                <small>Style, discovered locally</small>
            </span>
        </a>
        <div class="auth-story__copy">
            <p class="eyebrow">ACCOUNT RECOVERY</p>
            <h2>Choose a new password.</h2>
            <p>Your reset link works once and expires after one hour.</p>
        </div>
        <p class="auth-story__note">Keep your password private.</p>
    </aside>
    <div class="auth-panel">
        <main class="auth-container">
            <a class="auth-home" href="login.php">← Back to log in</a>
            <p class="eyebrow">ACCOUNT SECURITY</p>
            <h1>Reset password</h1>
            <p>Choose a new password with at least 8 characters.</p>

            <?php if ($message !== ''): ?>
                <p class="alert <?= $messageType === 'success' ? 'success' : 'error' ?>"
                   role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if ($tokenUsable): ?>
                <form method="post" action="reset-password.php">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="password">New password</label>
                    <input id="password" type="password" name="password" minlength="8" maxlength="4096"
                           autocomplete="new-password" required>
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation"
                           minlength="8" maxlength="4096" autocomplete="new-password" required>
                    <button type="submit">Save new password</button>
                </form>
            <?php else: ?>
                <p class="alert error">This reset link is invalid or expired. Request a new one to continue.</p>
                <p class="auth-switch"><a href="forgot-password.php">Request another reset link</a></p>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../resources/views/partials/footer.php'; ?>
<script src="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js" defer></script>
</body>
</html>
