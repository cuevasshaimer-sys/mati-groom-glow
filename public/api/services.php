<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/Controllers/ServiceController.php';
require_once __DIR__ . '/../../app/Models/Service.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $shopId = filter_input(INPUT_GET, 'shop_id', FILTER_VALIDATE_INT);
    if (!$shopId || $shopId < 1) {
        json_response(['error' => 'A valid shop_id is required.'], 422);
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT services.*, services.name AS service_name
             FROM services
             JOIN shops ON services.shop_id = shops.id
             WHERE services.shop_id = ? AND shops.status = 'approved'
             ORDER BY services.name"
        );
        $stmt->execute([$shopId]);
        json_response(['data' => $stmt->fetchAll()]);
    } catch (PDOException $e) {
        error_log('Service list API failed: ' . $e->getMessage());
        json_response(['error' => 'Unable to load services.'], 500);
    }
}

if (!in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    json_response(['error' => 'Method not allowed.'], 405);
}

AuthMiddleware::check(true);
require_csrf_token(true);

try {
    $data = read_json_body();
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 400);
}

$role = $_SESSION['user_role'] ?? '';
$userId = (int) $_SESSION['user_id'];
if (!in_array($role, ['owner', 'admin'], true)) {
    json_response(['error' => 'Owner or administrator access required.'], 403);
}

try {
    if ($method === 'POST') {
        $shopId = filter_var($data['shop_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$shopId || $shopId < 1) {
            json_response(['error' => 'A valid shop_id is required.'], 422);
        }

        $shopCheck = $pdo->prepare(
            'SELECT id FROM shops WHERE id = ?'
            . ($role === 'owner' ? ' AND owner_id = ?' : '')
        );
        $shopCheck->execute(
            $role === 'owner' ? [$shopId, $userId] : [$shopId]
        );
        if (!$shopCheck->fetch()) {
            json_response(['error' => 'Shop not found or access denied.'], 404);
        }

        $serviceData = ServiceController::validateInput($data);
        if (!is_array($serviceData)) {
            json_response(['error' => $serviceData], 422);
        }

        $serviceData['shop_id'] = $shopId;
        (new Service($pdo))->create($serviceData);
        json_response([
            'message' => 'Service created.',
            'id' => (int) $pdo->lastInsertId(),
        ], 201);
    }

    $serviceId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$serviceId || $serviceId < 1) {
        json_response(['error' => 'A valid service id is required.'], 422);
    }

    $serviceData = [];
    if ($method === 'PUT') {
        $serviceData = ServiceController::validateInput($data);
        if (!is_array($serviceData)) {
            json_response(['error' => $serviceData], 422);
        }
    }

    if ($role === 'admin') {
        $sql = $method === 'DELETE'
            ? 'DELETE FROM services WHERE id = ?'
            : 'UPDATE services SET name = ?, description = ?, price = ?, duration_minutes = ? WHERE id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(
            $method === 'DELETE'
                ? [$serviceId]
                : [
                    $serviceData['service_name'],
                    $serviceData['description'],
                    $serviceData['price'],
                    $serviceData['duration_minutes'],
                    $serviceId,
                ]
        );
    } elseif ($method === 'DELETE') {
        $stmt = $pdo->prepare(
            'DELETE services FROM services
             JOIN shops ON services.shop_id = shops.id
             WHERE services.id = ? AND shops.owner_id = ?'
        );
        $stmt->execute([$serviceId, $userId]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE services
             JOIN shops ON services.shop_id = shops.id
             SET services.name = ?, services.description = ?,
                 services.price = ?, services.duration_minutes = ?
             WHERE services.id = ? AND shops.owner_id = ?'
        );
        $stmt->execute([
            $serviceData['service_name'],
            $serviceData['description'],
            $serviceData['price'],
            $serviceData['duration_minutes'],
            $serviceId,
            $userId,
        ]);
    }

    if ($method === 'DELETE' && $stmt->rowCount() === 0) {
        json_response(['error' => 'Service not found or access denied.'], 404);
    }

    if ($method === 'PUT' && $stmt->rowCount() === 0) {
        $check = $pdo->prepare(
            'SELECT services.id
             FROM services
             JOIN shops ON services.shop_id = shops.id
             WHERE services.id = ?'
             . ($role === 'owner' ? ' AND shops.owner_id = ?' : '')
        );
        $check->execute(
            $role === 'owner' ? [$serviceId, $userId] : [$serviceId]
        );
        if (!$check->fetch()) {
            json_response(['error' => 'Service not found or access denied.'], 404);
        }
    }

    json_response([
        'message' => $method === 'DELETE' ? 'Service deleted.' : 'Service updated.',
    ]);
} catch (PDOException $e) {
    error_log('Service write API failed: ' . $e->getMessage());
    json_response(['error' => 'Unable to save the service.'], 500);
}
