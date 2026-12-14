<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Models/Shop.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_response(['error' => 'Method not allowed.'], 405);
}

$searchInput = $_GET['search'] ?? '';
if (!is_string($searchInput)) {
    json_response(['error' => 'Search must be a string.'], 422);
}

$search = trim($searchInput);
if (strlen($search) > 100) {
    json_response(['error' => 'Search must be 100 characters or fewer.'], 422);
}

$categoryId = null;
if (isset($_GET['category_id'])) {
    $categoryInput = $_GET['category_id'];
    if ($categoryInput !== '' && !is_string($categoryInput)) {
        json_response(['error' => 'A valid category_id is required.'], 422);
    }

    if ($categoryInput !== '') {
        $categoryId = filter_var($categoryInput, FILTER_VALIDATE_INT);
    }

    if ($categoryInput !== '' && ($categoryId === false || $categoryId < 1)) {
        json_response(['error' => 'A valid category_id is required.'], 422);
    }
}

try {
    $shopModel = new Shop($pdo);
    if (isset($_GET['map']) && $_GET['map'] === '1') {
        $shops = $shopModel->getApprovedForMap([
            'search' => $search,
            'category_id' => $categoryId,
        ]);
    } else {
        $shops = $shopModel->getApproved([
            'search' => $search,
            'category_id' => $categoryId,
        ]);
    }

    json_response(['data' => $shops]);
} catch (PDOException $e) {
    error_log('Shop list API failed: ' . $e->getMessage());
    json_response(['error' => 'Unable to load shops.'], 500);
} catch (RuntimeException $e) {
    error_log('Mati City shop map failed: ' . $e->getMessage());
    json_response(['error' => 'Unable to load the Mati City map.'], 500);
}
