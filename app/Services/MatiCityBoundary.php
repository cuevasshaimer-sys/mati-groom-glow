<?php

final class MatiCityBoundary
{
    private const DATA_FILE = __DIR__ . '/../../resources/geography/mati-city-boundary.geojson';
    private const BARANGAYS = [
        'badas',
        'bobon',
        'buso',
        'cabuaya',
        'central',
        'culian',
        'dahican',
        'danao',
        'dawan',
        'don enrique lopez',
        'don martin marundan',
        'don salvador lopez sr',
        'don salvador lopez, sr',
        'langka',
        'lawigan',
        'libudon',
        'luban',
        'macambol',
        'mamali',
        'matiao',
        'mayo',
        'sainz',
        'sanghay',
        'tagabakid',
        'tagbinonga',
        'taguibo',
        'tamisan',
    ];

    private static ?array $document = null;
    private static ?array $bounds = null;

    public static function getMapConfig(): array
    {
        $document = self::getDocument();
        $center = $document['mapCenter'] ?? null;

        if (
            !is_array($center)
            || !isset($center['latitude'], $center['longitude'])
            || !is_numeric($center['latitude'])
            || !is_numeric($center['longitude'])
        ) {
            throw new RuntimeException('Mati City map center metadata is invalid.');
        }

        $latitude = (float) $center['latitude'];
        $longitude = (float) $center['longitude'];
        if (!self::contains($latitude, $longitude)) {
            throw new RuntimeException('Mati City map center is outside its boundary.');
        }

        return [
            'center' => [$latitude, $longitude],
            'bounds' => self::getBounds(),
            'boundary' => self::getFeature(),
        ];
    }

    public static function getFeature(): array
    {
        $feature = self::getDocument()['features'][0] ?? null;
        if (!is_array($feature)) {
            throw new RuntimeException('Mati City boundary feature is missing.');
        }

        return $feature;
    }

    public static function getBounds(): array
    {
        if (self::$bounds !== null) {
            return self::$bounds;
        }

        $bounds = [
            'south' => INF,
            'west' => INF,
            'north' => -INF,
            'east' => -INF,
        ];
        self::collectBounds(
            self::getFeature()['geometry']['coordinates'],
            $bounds
        );

        foreach ($bounds as $coordinate) {
            if (!is_finite($coordinate)) {
                throw new RuntimeException('Mati City boundary has invalid coordinates.');
            }
        }

        if ($bounds['south'] > $bounds['north'] || $bounds['west'] > $bounds['east']) {
            throw new RuntimeException('Mati City boundary has no coordinates.');
        }

        self::$bounds = [
            [$bounds['south'], $bounds['west']],
            [$bounds['north'], $bounds['east']],
        ];

        return self::$bounds;
    }

    public static function contains(float $latitude, float $longitude): bool
    {
        if (
            !is_finite($latitude) || !is_finite($longitude)
            || $latitude < -90 || $latitude > 90
            || $longitude < -180 || $longitude > 180
        ) {
            return false;
        }

        $geometry = self::getFeature()['geometry'];
        $polygons = $geometry['type'] === 'Polygon'
            ? [$geometry['coordinates']]
            : $geometry['coordinates'];

        foreach ($polygons as $polygon) {
            if (!$polygon) {
                continue;
            }

            $outerResult = self::pointInRing(
                $longitude,
                $latitude,
                $polygon[0]
            );
            if ($outerResult === 0) {
                continue;
            }
            if ($outerResult === -1) {
                return true;
            }

            $insideHole = false;
            foreach (array_slice($polygon, 1) as $hole) {
                $holeResult = self::pointInRing(
                    $longitude,
                    $latitude,
                    $hole
                );
                if ($holeResult === -1) {
                    return true;
                }
                if ($holeResult === 1) {
                    $insideHole = true;
                    break;
                }
            }

            if (!$insideHole) {
                return true;
            }
        }

        return false;
    }

    public static function isMatiBarangay(?string $barangay): bool
    {
        if ($barangay === null) {
            return false;
        }

        $normalized = strtolower(trim($barangay));
        $normalized = preg_replace('/^(?:barangay|brgy\.?)\s*/', '', $normalized);
        $normalized = str_replace('.', '', (string) $normalized);
        $normalized = preg_replace('/\s+/', ' ', (string) $normalized);

        return in_array(trim((string) $normalized), self::BARANGAYS, true);
    }

    public static function isMatiAddress(?string $address): bool
    {
        if ($address === null) {
            return false;
        }

        $normalized = strtolower(trim($address));

        return strpos($normalized, 'mati city') !== false
            || preg_match('/\bmati\s*,\s*davao oriental\b/', $normalized) === 1;
    }

    private static function getDocument(): array
    {
        if (self::$document !== null) {
            return self::$document;
        }

        if (!is_file(self::DATA_FILE)) {
            throw new RuntimeException('Mati City boundary data file is missing.');
        }

        $contents = file_get_contents(self::DATA_FILE);
        if (!is_string($contents)) {
            throw new RuntimeException('Mati City boundary data could not be read.');
        }

        try {
            $document = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Mati City boundary data is not valid JSON.',
                0,
                $exception
            );
        }

        $feature = is_array($document)
            ? ($document['features'][0] ?? null)
            : null;
        $geometry = is_array($feature) ? ($feature['geometry'] ?? null) : null;
        if (
            !is_array($geometry)
            || !in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)
            || !is_array($geometry['coordinates'] ?? null)
            || ($feature['properties']['shapeName'] ?? null) !== 'City of Mati'
        ) {
            throw new RuntimeException('Mati City boundary geometry is invalid.');
        }

        self::$document = $document;

        return self::$document;
    }

    private static function collectBounds(array $coordinates, array &$bounds): void
    {
        if (
            count($coordinates) === 2
            && is_numeric($coordinates[0])
            && is_numeric($coordinates[1])
        ) {
            $longitude = (float) $coordinates[0];
            $latitude = (float) $coordinates[1];
            $bounds['south'] = min($bounds['south'], $latitude);
            $bounds['west'] = min($bounds['west'], $longitude);
            $bounds['north'] = max($bounds['north'], $latitude);
            $bounds['east'] = max($bounds['east'], $longitude);
            return;
        }

        foreach ($coordinates as $coordinate) {
            if (is_array($coordinate)) {
                self::collectBounds($coordinate, $bounds);
            }
        }
    }

    private static function pointInRing(
        float $longitude,
        float $latitude,
        array $ring
    ): int {
        $inside = false;
        $pointCount = count($ring);
        if ($pointCount < 3) {
            return 0;
        }

        for ($current = 0, $previous = $pointCount - 1; $current < $pointCount; $previous = $current++) {
            $x1 = (float) $ring[$previous][0];
            $y1 = (float) $ring[$previous][1];
            $x2 = (float) $ring[$current][0];
            $y2 = (float) $ring[$current][1];

            if (self::pointOnSegment($longitude, $latitude, $x1, $y1, $x2, $y2)) {
                return -1;
            }

            if (($y1 > $latitude) !== ($y2 > $latitude)) {
                $intersection = $x1
                    + (($latitude - $y1) * ($x2 - $x1) / ($y2 - $y1));
                if ($longitude < $intersection) {
                    $inside = !$inside;
                }
            }
        }

        return $inside ? 1 : 0;
    }

    private static function pointOnSegment(
        float $longitude,
        float $latitude,
        float $x1,
        float $y1,
        float $x2,
        float $y2
    ): bool {
        $crossProduct = (($latitude - $y1) * ($x2 - $x1))
            - (($longitude - $x1) * ($y2 - $y1));
        if (abs($crossProduct) > 1.0e-10) {
            return false;
        }

        $epsilon = 1.0e-10;

        return $longitude >= min($x1, $x2) - $epsilon
            && $longitude <= max($x1, $x2) + $epsilon
            && $latitude >= min($y1, $y2) - $epsilon
            && $latitude <= max($y1, $y2) + $epsilon;
    }
}
