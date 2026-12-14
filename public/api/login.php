<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_response(['csrf_token' => csrf_token()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    json_response(['error' => 'Method not allowed.'], 405);
}

require_csrf_token(true);

try {
    $data = read_json_body();
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 400);
}

$auth = new AuthController($pdo);
if (!$auth->login($data['email'] ?? null, $data['password'] ?? null)) {
    json_response(['error' => 'Email or password is incorrect.'], 401);
}

json_response([
    'message' => 'Logged in.',
    'user' => [
        'id' => (int) $_SESSION['user_id'],
        'name' => (string) $_SESSION['user_name'],
        'role' => (string) $_SESSION['user_role'],
    ],
    'csrf_token' => csrf_token(),
]);
