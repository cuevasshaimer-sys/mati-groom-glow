<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Middleware/OwnerMiddleware.php';
require_once __DIR__ . '/../../app/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../../app/Models/Shop.php';
require_once __DIR__ . '/../../app/Patterns/Creational/ShopFactory.php';

$method = $_SERVER['REQUEST_METHOD'];
$shopModel = new Shop($pdo);

if ($method === 'GET') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        json_response(['error' => 'A valid shop id is required.'], 422);
    }

    try {
        $shop = $shopModel->findById($id);
        if (!$shop || $shop['status'] !== 'approved') {
            json_response(['error' => 'Shop not found.'], 404);
        }

        unset($shop['owner_id']);
        json_response(['data' => $shop]);
    } catch (PDOException $e) {
        error_log('Shop detail API failed: ' . $e->getMessage());
        json_response(['error' => 'Unable to load the shop.'], 500);
    }
}

if (!in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    json_response(['error' => 'Method not allowed.'], 405);
}

if ($method === 'DELETE') {
    AuthMiddleware::check(true);
    require_csrf_token(true);

    try {
        $data = read_json_body();
    } catch (InvalidArgumentException $e) {
        json_response(['error' => $e->getMessage()], 400);
    }

    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        json_response(['error' => 'A valid shop id is required.'], 422);
    }

    try {
        if (($_SESSION['user_role'] ?? null) === 'admin') {
            $deleted = $shopModel->delete($id);
        } elseif (($_SESSION['user_role'] ?? null) === 'owner') {
            $deleted = $shopModel->deleteOwned($id, (int) $_SESSION['user_id']);
        } else {
            json_response(['error' => 'Owner or administrator access required.'], 403);
        }

        if (!$deleted) {
            json_response(['error' => 'Shop not found or access denied.'], 404);
        }

        json_response(['message' => 'Shop deleted.']);
    } catch (PDOException $e) {
        error_log('Shop delete API failed: ' . $e->getMessage());
        json_response(['error' => 'Unable to delete the shop.'], 500);
    }
}

OwnerMiddleware::check(true);
require_csrf_token(true);

try {
    $data = read_json_body();
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 400);
}

$type = $data['type'] ?? null;
try {
    $shopData = ShopFactory::createShop($type, $data);
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 422);
}

try {
    if ($method === 'POST') {
        $shopData['owner_id'] = (int) $_SESSION['user_id'];
        $shopModel->create($shopData);

        json_response([
            'message' => 'Shop submitted for approval.',
            'id' => (int) $pdo->lastInsertId(),
        ], 201);
    }

    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        json_response(['error' => 'A valid shop id is required.'], 422);
    }

    if (!$shopModel->update($id, (int) $_SESSION['user_id'], $shopData)) {
        json_response(['error' => 'Shop not found or access denied.'], 404);
    }

    json_response(['message' => 'Shop updated and submitted for review.']);
} catch (PDOException $e) {
    error_log('Shop write API failed: ' . $e->getMessage());
    json_response(['error' => 'Unable to save the shop.'], 500);
}
