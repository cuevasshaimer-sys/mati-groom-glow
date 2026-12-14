<?php

require_once __DIR__ . '/../app/Services/MatiCityBoundary.php';

$config = MatiCityBoundary::getMapConfig();
$center = $config['center'];
$bounds = $config['bounds'];
$checks = [
    'OSM city-center coordinate is inside the boundary' =>
        MatiCityBoundary::contains($center[0], $center[1]),
    'coordinate beyond the boundary is excluded' =>
        !MatiCityBoundary::contains($center[0], $bounds[1][1] + 0.01),
    'Mati barangay names with a Brgy prefix are normalized' =>
        MatiCityBoundary::isMatiBarangay('Brgy. Dahican'),
    'coordinate-less shops require an explicit Mati address' =>
        MatiCityBoundary::isMatiAddress('Purok 1, Brgy. Dahican, Mati City'),
    'other cities are not accepted as Mati addresses' =>
        !MatiCityBoundary::isMatiAddress('Central, Davao City'),
    'non-Mati barangays are excluded' =>
        !MatiCityBoundary::isMatiBarangay('Davao City'),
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

echo 'Mati City boundary checks passed.' . PHP_EOL;
