<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/Services/OverpassMapService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_response(['error' => 'Method not allowed.'], 405);
}

try {
    json_response(OverpassMapService::getPlaces());
} catch (RuntimeException $exception) {
    error_log('Mati City OpenStreetMap lookup failed: ' . $exception->getMessage());
    json_response(['error' => 'Existing OpenStreetMap places are temporarily unavailable.'], 503);
}
