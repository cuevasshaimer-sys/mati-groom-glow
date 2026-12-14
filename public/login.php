<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';

$auth = new AuthController($pdo);
$message = '';
$email = '';

if (isset($_SESSION['user_id'])) {
    $destinations = [
        'admin' => '../resources/views/admin/dashboard.php',
        'owner' => '../resources/views/owner/dashboard.php',
        'customer' => '../resources/views/customer/dashboard.php',
    ];
    $role = $_SESSION['user_role'] ?? 'customer';
    header('Location: ' . ($destinations[$role] ?? 'index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($auth->login($email, $password)) {
        $destinations = [
            'admin' => '../resources/views/admin/dashboard.php',
            'owner' => '../resources/views/owner/dashboard.php',
            'customer' => '../resources/views/customer/dashboard.php',
        ];
        $role = $_SESSION['user_role'] ?? 'customer';
        header('Location: ' . ($destinations[$role] ?? 'index.php'));
        exit;
    }

    $message = 'Email or password is incorrect.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#241712">
    <title>Log in - <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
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
            <p class="eyebrow">WELCOME BACK</p>
            <h2>Your next great local find is waiting.</h2>
            <p>Sign in to browse approved shops, services, and locations around Mati City.</p>
        </div>
        <p class="auth-story__note">Editorial salon imagery · Not a local business listing</p>
    </aside>
    <div class="auth-panel">
        <main class="auth-container">
            <a class="auth-home" href="index.php">← Back to home</a>
            <p class="eyebrow">YOUR ACCOUNT</p>
            <h1>Welcome back</h1>
            <p>Log in to your Mati Groom &amp; Glow account.</p>

            <?php if (isset($_GET['registered'])): ?>
                <p class="alert success">Account created. You can now log in.</p>
            <?php endif; ?>
            <?php if (isset($_GET['reset'])): ?>
                <p class="alert success">Your password has been reset. You can now log in.</p>
            <?php endif; ?>
            <?php if ($message !== ''): ?>
                <p class="alert error"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="login.php">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" autocomplete="email"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" aria-controls="password"
                            aria-label="Show password" aria-pressed="false" data-password-toggle>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                            <path class="password-toggle__slash" d="m3 3 18 18"></path>
                        </svg>
                    </button>
                </div>
                <p class="auth-switch auth-forgot-password">
                    <a href="forgot-password.php">Forgot password?</a>
                </p>
                <button type="submit">Log in</button>
            </form>

            <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../resources/views/partials/footer.php'; ?>
<script src="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js" defer></script>
</body>
</html>
