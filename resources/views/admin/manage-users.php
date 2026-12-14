<?php

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../../app/Models/User.php';

AdminMiddleware::check();
$userModel = new User($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$id || $id < 1 || $id === (int) $_SESSION['user_id']) {
        $message = 'Choose a different valid account.';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $target = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $target->execute([$id]);
        $targetRole = $target->fetchColumn();
        $adminCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin'"
        )->fetchColumn();

        if ($targetRole === false) {
            $message = 'User not found.';
        } elseif ($targetRole === 'admin' && $adminCount <= 1) {
            $message = 'The last administrator cannot be deleted.';
        } else {
            $userModel->delete($id);
            header('Location: manage-users.php?updated=1');
            exit;
        }
    } elseif (($_POST['action'] ?? '') === 'role') {
        $role = (string) ($_POST['role'] ?? '');
        $target = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $target->execute([$id]);
        $targetRole = $target->fetchColumn();
        $adminCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin'"
        )->fetchColumn();

        if ($targetRole === false) {
            $message = 'User not found.';
        } elseif ($targetRole === 'admin' && $role !== 'admin' && $adminCount <= 1) {
            $message = 'The last administrator cannot be demoted.';
        } elseif ($userModel->updateRole($id, $role)) {
            header('Location: manage-users.php?updated=1');
            exit;
        } else {
            $message = 'Select a valid account role.';
        }
    } else {
        http_response_code(400);
        $message = 'Invalid account action.';
    }
}

$users = $userModel->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage users - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main class="dashboard">
    <h1>Manage accounts</h1>
    <?php if (isset($_GET['updated'])): ?><p class="alert success">Account changes saved.</p><?php endif; ?>
    <?php if ($message !== ''): ?><p class="alert error"><?= e($message) ?></p><?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['name']) ?></td>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e($user['phone'] ?? '') ?></td>
                    <td>
                        <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                            <form method="post" action="manage-users.php" class="inline-form">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                <input type="hidden" name="action" value="role">
                                <select name="role" aria-label="Role for <?= e($user['name']) ?>">
                                    <?php foreach (['customer', 'owner', 'admin'] as $role): ?>
                                        <option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Save role</button>
                            </form>
                        <?php else: ?>
                            <?= e(ucfirst($user['role'])) ?> (you)
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                            <form class="inline-form confirm-delete" method="post" action="manage-users.php">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn-danger" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
