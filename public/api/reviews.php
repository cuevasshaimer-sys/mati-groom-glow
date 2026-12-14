<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/Models/Review.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $shopId = filter_input(INPUT_GET, 'shop_id', FILTER_VALIDATE_INT);
    if (!$shopId || $shopId < 1) {
        json_response(['error' => 'A valid shop_id is required.'], 422);
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT reviews.id, reviews.shop_id, users.name,
                    reviews.rating, reviews.comment, reviews.created_at
             FROM reviews
             JOIN users ON reviews.user_id = users.id
             JOIN shops ON reviews.shop_id = shops.id
             WHERE reviews.shop_id = ? AND shops.status = 'approved'
             ORDER BY reviews.created_at DESC"
        );
        $stmt->execute([$shopId]);
        json_response(['data' => $stmt->fetchAll()]);
    } catch (PDOException $e) {
        error_log('Review list API failed: ' . $e->getMessage());
        json_response(['error' => 'Unable to load reviews.'], 500);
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
$reviewModel = new Review($pdo);

try {
    if ($method === 'POST') {
        if ($role !== 'customer') {
            json_response(['error' => 'Customer account required.'], 403);
        }

        $shopId = filter_var($data['shop_id'] ?? null, FILTER_VALIDATE_INT);
        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
        $comment = $data['comment'] ?? '';

        if (
            !$shopId || $shopId < 1 || $rating === false
            || $rating < 1 || $rating > 5 || !is_string($comment)
        ) {
            json_response(['error' => 'Select a shop and provide a rating from 1 to 5.'], 422);
        }
        $comment = trim($comment);
        if (strlen($comment) > 5000) {
            json_response(['error' => 'Review must be 5,000 characters or fewer.'], 422);
        }

        $check = $pdo->prepare(
            "SELECT id FROM shops WHERE id = ? AND status = 'approved'"
        );
        $check->execute([$shopId]);
        if (!$check->fetch()) {
            json_response(['error' => 'Shop not found.'], 404);
        }

        $reviewModel->create($shopId, $userId, $rating, $comment ?: null);
        json_response([
            'message' => 'Review submitted.',
            'id' => (int) $pdo->lastInsertId(),
        ], 201);
    }

    $reviewId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$reviewId || $reviewId < 1) {
        json_response(['error' => 'A valid review id is required.'], 422);
    }

    if ($method === 'DELETE') {
        if ($role === 'admin') {
            $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ?');
            $stmt->execute([$reviewId]);
        } elseif ($role === 'customer') {
            $stmt = $pdo->prepare(
                'DELETE FROM reviews WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$reviewId, $userId]);
        } else {
            json_response(['error' => 'Customer or administrator access required.'], 403);
        }

        if ($stmt->rowCount() === 0) {
            json_response(['error' => 'Review not found or access denied.'], 404);
        }
    } else {
        if ($role !== 'customer') {
            json_response(['error' => 'Customer account required.'], 403);
        }

        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
        $comment = $data['comment'] ?? '';
        if (
            $rating === false || $rating < 1 || $rating > 5
            || !is_string($comment) || strlen($comment) > 5000
        ) {
            json_response(['error' => 'Provide a rating from 1 to 5 and a review under 5,000 characters.'], 422);
        }

        $comment = trim($comment);
        $reviewModel->update($reviewId, $userId, $rating, $comment);
        $stmt = $pdo->prepare(
            'SELECT id FROM reviews WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$reviewId, $userId]);
        if (!$stmt->fetch()) {
            json_response(['error' => 'Review not found or access denied.'], 404);
        }
    }

    json_response([
        'message' => $method === 'DELETE' ? 'Review deleted.' : 'Review updated.',
    ]);
} catch (PDOException $e) {
    error_log('Review write API failed: ' . $e->getMessage());
    json_response(['error' => 'Unable to save the review.'], 500);
}
