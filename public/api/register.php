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
$result = $auth->register(
    $data['name'] ?? '',
    $data['email'] ?? '',
    $data['phone'] ?? '',
    $data['password'] ?? '',
    $data['role'] ?? 'customer'
);

if ($result !== true) {
    json_response(['error' => $result], 422);
}

json_response([
    'message' => 'Account created successfully.',
    'id' => (int) $pdo->lastInsertId(),
], 201);
