<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/PasswordResetService.php';

$service = new PasswordResetService($pdo);
$email = '';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $emailInput = $_POST['email'] ?? '';
    if (!is_string($emailInput)) {
        $message = 'Enter a valid email address.';
        $messageType = 'error';
    } else {
        $email = strtolower(trim($emailInput));
        if (
            strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $message = 'Enter a valid email address.';
            $messageType = 'error';
        } else {
            try {
                $service->requestResetLink($email);
                $message = 'If an account matches that email address, a reset link will be sent. Check your inbox and spam folder. If no email arrives, contact the administrator to check mail delivery settings.';
                $messageType = 'success';
            } catch (RuntimeException $exception) {
                error_log('Password reset request failed: ' . $exception->getMessage());
                $message = 'Password reset email is not configured on this server. Please contact the administrator.';
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#241712">
    <title>Forgot password - <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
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
            <h2>Let’s get you back to your account.</h2>
            <p>Enter the email address you used to register. If it matches an account, we’ll send a secure reset link.</p>
        </div>
        <p class="auth-story__note">Reset links expire after one hour.</p>
    </aside>
    <div class="auth-panel">
        <main class="auth-container">
            <a class="auth-home" href="login.php">← Back to log in</a>
            <p class="eyebrow">PASSWORD HELP</p>
            <h1>Forgot password?</h1>
            <p>We’ll email you a one-time link to choose a new password.</p>

            <?php if ($message !== ''): ?>
                <p class="alert <?= $messageType === 'success' ? 'success' : 'error' ?>"
                   role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="forgot-password.php">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" maxlength="150" autocomplete="email"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                <button type="submit">Send reset link</button>
            </form>

            <p class="auth-switch">Remembered it? <a href="login.php">Log in</a></p>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../resources/views/partials/footer.php'; ?>
<script src="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js" defer></script>
</body>
</html>
