<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';

$auth = new AuthController($pdo);
$message = '';
$name = '';
$email = '';
$phone = '';
$role = 'customer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $role = (string) ($_POST['role'] ?? 'customer');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';
    if (!is_string($password) || !is_string($passwordConfirmation)) {
        $result = 'Invalid registration details.';
    } elseif ($password !== $passwordConfirmation) {
        $result = 'Passwords do not match.';
    } else {
        $result = $auth->register(
            $name,
            $email,
            $phone,
            $password,
            $role
        );
    }

    if ($result === true) {
        header('Location: login.php?registered=1');
        exit;
    }

    $message = $result;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#241712">
    <title>Create account - <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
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
            <p class="eyebrow">JOIN THE COMMUNITY</p>
            <h2>Make room for a little self-care.</h2>
            <p>Discover local grooming and beauty spots, or register as an owner and submit your business for review.</p>
        </div>
        <p class="auth-story__note">Editorial salon imagery · Not a local business listing</p>
    </aside>
    <div class="auth-panel">
        <main class="auth-container">
            <a class="auth-home" href="index.php">← Back to home</a>
            <p class="eyebrow">GET STARTED</p>
            <h1>Create an account</h1>
            <p>Join as a customer or register as a shop owner.</p>

            <?php if ($message !== ''): ?>
                <p class="alert error"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="register.php">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="name">Full name</label>
                <input id="name" name="name" maxlength="100" autocomplete="name"
                       value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" maxlength="150" autocomplete="email"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="phone">Phone number <span class="muted">(optional)</span></label>
                <input id="phone" name="phone" maxlength="30" autocomplete="tel"
                       value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">
                <label for="role">Account type</label>
                <select id="role" name="role" required>
                    <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option>
                    <option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>Shop owner</option>
                </select>
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" type="password" name="password" minlength="8" maxlength="4096"
                           autocomplete="new-password" required>
                    <button class="password-toggle" type="button" aria-controls="password"
                            aria-label="Show password" aria-pressed="false" data-password-toggle>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                            <path class="password-toggle__slash" d="m3 3 18 18"></path>
                        </svg>
                    </button>
                </div>
                <label for="password_confirmation">Confirm password</label>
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
                <button type="submit">Create account</button>
            </form>

            <p class="auth-switch">Already registered? <a href="login.php">Log in</a></p>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../resources/views/partials/footer.php'; ?>
<script src="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js" defer></script>
</body>
</html>
