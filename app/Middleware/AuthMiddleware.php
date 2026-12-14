<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

class AuthMiddleware
{
    public static function check(bool $json = false): void
    {
        if (!isset($_SESSION['user_id'])) {
            self::rejectUnauthenticated($json);
        }

        $userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
        if ($userId === false || $userId < 1) {
            self::invalidateSession();
            self::rejectUnauthenticated($json);
        }

        global $pdo;
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $role = $stmt->fetchColumn();

        if (!in_array($role, ['customer', 'owner', 'admin'], true)) {
            self::invalidateSession();
            self::rejectUnauthenticated($json);
        }

        $_SESSION['user_role'] = $role;
    }

    public static function requireRole(string $role, bool $json = false): void
    {
        self::check($json);

        if (($_SESSION['user_role'] ?? null) !== $role) {
            if ($json) {
                json_response(['error' => ucfirst($role) . ' access required.'], 403);
            }

            http_response_code(403);
            exit('Access denied.');
        }
    }

    private static function invalidateSession(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    private static function rejectUnauthenticated(bool $json): void
    {
        if ($json) {
            json_response(['error' => 'Authentication required.'], 401);
        }

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}
