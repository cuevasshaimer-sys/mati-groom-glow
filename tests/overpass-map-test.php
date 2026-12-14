<?php

require_once __DIR__ . '/../app/Services/OverpassMapService.php';

$config = MatiCityBoundary::getMapConfig();
$center = $config['center'];
$bounds = $config['bounds'];
$places = OverpassMapService::normalizeElements([
    [
        'type' => 'node',
        'id' => 101,
        'lat' => $center[0],
        'lon' => $center[1],
        'tags' => [
            'shop' => 'hairdresser',
            'hairdresser' => 'barber',
            'name' => 'Mati Barber',
            'addr:street' => 'Rizal Street',
            'addr:housenumber' => '12',
            'contact:phone' => '+63 900 000 0000',
        ],
    ],
    [
        'type' => 'way',
        'id' => 102,
        'center' => ['lat' => $center[0], 'lon' => $center[1]],
        'tags' => [
            'craft' => 'hairdresser',
            'name:en' => 'Mati Hair Salon',
            'contact:website' => 'https://example.test/salon',
        ],
    ],
    [
        'type' => 'node',
        'id' => 103,
        'lat' => $center[0],
        'lon' => $center[1],
        'tags' => ['shop' => 'clothes', 'name' => 'Not a salon'],
    ],
    [
        'type' => 'node',
        'id' => 104,
        'lat' => $bounds[1][0] + 0.1,
        'lon' => $center[1],
        'tags' => ['shop' => 'beauty', 'name' => 'Outside Mati'],
    ],
    [
        'type' => 'node',
        'id' => 105,
        'lat' => $center[0],
        'lon' => $center[1],
        'tags' => ['shop' => 'beauty'],
    ],
    [
        'type' => 'relation',
        'id' => 106,
        'center' => ['lat' => $center[0], 'lon' => $center[1]],
        'tags' => [
            'shop' => 'beauty',
            'website' => 'javascript:alert(1)',
        ],
    ],
]);

$checks = [
    'barbershop tag is classified and contact/address tags are retained' =>
        count($places) === 4
        && $places[0]['category_name'] === 'barbershop'
        && $places[0]['address'] === '12, Rizal Street'
        && $places[0]['phone'] === '+63 900 000 0000',
    'hairdresser ways are classified as salons and center coordinates are used' =>
        $places[1]['osm_type'] === 'way'
        && $places[1]['category_name'] === 'salon'
        && $places[1]['latitude'] === $center[0]
        && $places[1]['website'] === 'https://example.test/salon',
    'unnamed OSM places remain unnamed and unsafe website schemes are discarded' =>
        $places[2]['shop_name'] === null
        && $places[3]['website'] === null,
    'unrelated shops and places outside Mati are excluded' =>
        !in_array(104, array_column($places, 'osm_id'), true)
        && !in_array(103, array_column($places, 'osm_id'), true),
];

$failures = [];
foreach ($checks as $description => $passed) {
    if (!$passed) {
        $failures[] = $description;
    }
}

if ($failures) {
    foreach ($failures as $failure) {
        fwrite(STDERR, "FAIL: {$failure}" . PHP_EOL);
    }
    exit(1);
}

echo 'OpenStreetMap place normalization checks passed.' . PHP_EOL;
