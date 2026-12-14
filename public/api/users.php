<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Models/User.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    AdminMiddleware::check(true);

    try {
        $users = $pdo->query(
            'SELECT id, name, email, phone, role, created_at
             FROM users ORDER BY id DESC'
        )->fetchAll();
        json_response(['data' => $users]);
    } catch (PDOException $e) {
        error_log('User list API failed: ' . $e->getMessage());
        json_response(['error' => 'Unable to load users.'], 500);
    }
}

if (!in_array($method, ['PUT', 'DELETE'], true)) {
    header('Allow: GET, PUT, DELETE');
    json_response(['error' => 'Method not allowed.'], 405);
}

AuthMiddleware::check(true);
require_csrf_token(true);

try {
    $data = read_json_body();
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 400);
}

$userModel = new User($pdo);
$currentUserId = (int) $_SESSION['user_id'];
$isAdmin = ($_SESSION['user_role'] ?? null) === 'admin';

try {
    if ($method === 'PUT' && isset($data['role'])) {
        if (!$isAdmin) {
            json_response(['error' => 'Administrator access required.'], 403);
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_string($data['role'])) {
            json_response(['error' => 'Invalid account role.'], 422);
        }
        $role = $data['role'];
        if (!$id || $id < 1 || $id === $currentUserId) {
            json_response(['error' => 'Choose a different valid account.'], 422);
        }

        if (!in_array($role, ['customer', 'owner', 'admin'], true)) {
            json_response(['error' => 'Invalid account role.'], 422);
        }

        $target = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $target->execute([$id]);
        $targetRole = $target->fetchColumn();
        if ($targetRole === false) {
            json_response(['error' => 'User not found.'], 404);
        }

        if ($targetRole === 'admin' && $role !== 'admin') {
            $adminCount = (int) $pdo->query(
                "SELECT COUNT(*) FROM users WHERE role = 'admin'"
            )->fetchColumn();
            if ($adminCount <= 1) {
                json_response(['error' => 'The last administrator cannot be demoted.'], 409);
            }
        }

        if (!$userModel->updateRole($id, $role)) {
            json_response(['error' => 'Unable to update user role.'], 500);
        }

        json_response(['message' => 'User role updated.']);
    }

    if ($method === 'PUT') {
        $result = $userModel->updateProfile($currentUserId, $data);
        if ($result !== true) {
            json_response(['error' => $result], 422);
        }

        json_response(['message' => 'Profile updated.']);
    }

    if (!$isAdmin) {
        json_response(['error' => 'Administrator access required.'], 403);
    }

    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || $id === $currentUserId) {
        json_response(['error' => 'Choose a different valid account.'], 422);
    }

    $target = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $target->execute([$id]);
    if ($target->fetchColumn() === false) {
        json_response(['error' => 'User not found.'], 404);
    }

    $adminCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
    )->fetchColumn();
    $target->execute([$id]);
    if ($target->fetchColumn() === 'admin' && $adminCount <= 1) {
        json_response(['error' => 'The last administrator cannot be deleted.'], 409);
    }

    if (!$userModel->delete($id)) {
        json_response(['error' => 'User not found.'], 404);
    }

    json_response(['message' => 'User deleted.']);
} catch (PDOException $e) {
    error_log('User write API failed: ' . $e->getMessage());
    json_response(['error' => 'Unable to save the user.'], 500);
}
