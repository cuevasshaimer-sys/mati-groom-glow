<?php

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Mati Groom & Glow');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/mati-groom-glow/public');
}

if (!defined('PROJECT_URL')) {
    define('PROJECT_URL', rtrim(dirname(BASE_URL), '/'));
}

if (!defined('APP_URL')) {
    $applicationUrl = getenv('APP_URL');
    if ($applicationUrl === false || trim($applicationUrl) === '') {
        $applicationUrl = 'http://localhost' . BASE_URL;
    }

    $applicationScheme = strtolower((string) parse_url($applicationUrl, PHP_URL_SCHEME));
    if (
        !filter_var($applicationUrl, FILTER_VALIDATE_URL)
        || !in_array($applicationScheme, ['http', 'https'], true)
    ) {
        throw new RuntimeException('APP_URL must be an absolute HTTP or HTTPS URL.');
    }

    define('APP_URL', rtrim($applicationUrl, '/'));
}

date_default_timezone_set('Asia/Manila');

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => rtrim(dirname(BASE_URL), '/') . '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('valid_csrf_token')) {
    function valid_csrf_token($candidate): bool
    {
        return is_string($candidate)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $candidate);
    }
}

if (!function_exists('require_csrf_token')) {
    function require_csrf_token(bool $json = false): void
    {
        $candidate = $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? ($_POST['_csrf'] ?? '');

        if (valid_csrf_token($candidate)) {
            return;
        }

        if ($json) {
            json_response(['error' => 'Invalid or missing CSRF token.'], 403);
        }

        http_response_code(403);
        exit('Your session has expired. Reload the page and try again.');
    }
}

if (!function_exists('json_response')) {
    function json_response(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $payload,
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

if (!function_exists('read_json_body')) {
    function read_json_body(): array
    {
        $rawBody = file_get_contents('php://input');
        $data = json_decode($rawBody, true);

        if (!is_array($data)) {
            throw new InvalidArgumentException('Request body must be a JSON object.');
        }

        return $data;
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
