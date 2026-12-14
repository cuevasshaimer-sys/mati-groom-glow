<?php

require_once __DIR__ . '/MatiCityBoundary.php';

final class OverpassMapService
{
    private const ENDPOINT = 'https://overpass.openstreetmap.fr/api/interpreter';
    private const CACHE_TTL = 86400;
    private const STALE_CACHE_TTL = 604800;
    private const CACHE_FILE = __DIR__ . '/../../storage/cache/overpass-mati-city.json';

    public static function getPlaces(): array
    {
        $cacheDirectory = dirname(self::CACHE_FILE);
        if (!is_dir($cacheDirectory) && !mkdir($cacheDirectory, 0750, true) && !is_dir($cacheDirectory)) {
            throw new RuntimeException('OpenStreetMap cache directory could not be created.');
        }

        $lock = fopen(self::CACHE_FILE . '.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('OpenStreetMap cache could not be opened.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('OpenStreetMap cache could not be locked.');
            }

            $cached = self::readCache();
            if (
                $cached !== null
                && time() - $cached['cached_at'] < self::CACHE_TTL
            ) {
                return [
                    'data' => $cached['data'],
                    'cached_at' => $cached['cached_at'],
                    'stale' => false,
                ];
            }

            try {
                $places = self::fetchPlaces();
                $cachedAt = time();
                self::writeCache($places, $cachedAt);

                return [
                    'data' => $places,
                    'cached_at' => $cachedAt,
                    'stale' => false,
                ];
            } catch (RuntimeException $exception) {
                if (
                    $cached !== null
                    && time() - $cached['cached_at'] <= self::STALE_CACHE_TTL
                ) {
                    error_log('Serving stale Mati City OpenStreetMap data: ' . $exception->getMessage());

                    return [
                        'data' => $cached['data'],
                        'cached_at' => $cached['cached_at'],
                        'stale' => true,
                    ];
                }

                throw $exception;
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function normalizeElements(array $elements): array
    {
        $places = [];
        foreach ($elements as $element) {
            if (!is_array($element)) {
                continue;
            }

            $tags = $element['tags'] ?? [];
            $type = $element['type'] ?? '';
            $id = $element['id'] ?? null;
            $latitude = $element['lat'] ?? ($element['center']['lat'] ?? null);
            $longitude = $element['lon'] ?? ($element['center']['lon'] ?? null);
            if (
                !is_array($tags)
                || !in_array($type, ['node', 'way', 'relation'], true)
                || !is_numeric($id)
                || !is_numeric($latitude)
                || !is_numeric($longitude)
            ) {
                continue;
            }

            $latitude = (float) $latitude;
            $longitude = (float) $longitude;
            if (!MatiCityBoundary::contains($latitude, $longitude)) {
                continue;
            }

            $shopType = strtolower((string) ($tags['shop'] ?? ''));
            $craftType = strtolower((string) ($tags['craft'] ?? ''));
            $hairdresserType = strtolower((string) ($tags['hairdresser'] ?? ''));
            if (
                !in_array($shopType, ['barber', 'hairdresser', 'beauty'], true)
                && $craftType !== 'hairdresser'
            ) {
                continue;
            }

            $category = $shopType === 'barber' || $hairdresserType === 'barber'
                ? 'barbershop'
                : 'salon';

            $address = self::firstTag($tags, ['addr:full']);
            if ($address === null) {
                $street = self::joinAddressParts([
                    self::firstTag($tags, ['addr:housenumber']),
                    self::firstTag($tags, ['addr:street']),
                ]);
                $address = self::joinAddressParts([
                    $street,
                    self::firstTag($tags, ['addr:suburb', 'addr:place']),
                    self::firstTag($tags, ['addr:city']),
                ]);
            }

            $places[] = [
                'osm_type' => $type,
                'osm_id' => (int) $id,
                'shop_name' => self::firstTag($tags, ['name', 'name:en']),
                'category_name' => $category,
                'address' => $address,
                'phone' => self::firstTag($tags, ['contact:phone', 'phone']),
                'email' => self::firstTag($tags, ['contact:email', 'email']),
                'website' => self::validWebsite(
                    self::firstTag($tags, ['contact:website', 'website'])
                ),
                'opening_hours' => self::firstTag($tags, ['opening_hours']),
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];
        }

        return $places;
    }

    private static function fetchPlaces(): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for OpenStreetMap lookups.');
        }

        $bounds = MatiCityBoundary::getBounds();
        $south = $bounds[0][0];
        $west = $bounds[0][1];
        $north = $bounds[1][0];
        $east = $bounds[1][1];
        $bbox = implode(',', [$south, $west, $north, $east]);
        $query = '[out:json][timeout:25];('
            . 'node["shop"~"^(barber|hairdresser|beauty)$"](' . $bbox . ');'
            . 'way["shop"~"^(barber|hairdresser|beauty)$"](' . $bbox . ');'
            . 'relation["shop"~"^(barber|hairdresser|beauty)$"](' . $bbox . ');'
            . 'node["craft"="hairdresser"](' . $bbox . ');'
            . 'way["craft"="hairdresser"](' . $bbox . ');'
            . 'relation["craft"="hairdresser"](' . $bbox . ');'
            . ');out center tags;';

        $handle = curl_init(self::ENDPOINT);
        if ($handle === false) {
            throw new RuntimeException('OpenStreetMap request could not be initialized.');
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['data' => $query]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                'User-Agent: MatiGroomAndGlow/1.0 (Mati City shop locator)',
            ],
        ]);

        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if (!is_string($response) || $status !== 200) {
            throw new RuntimeException(
                'OpenStreetMap lookup failed'
                . ($status ? ' with HTTP ' . $status : '')
                . ($error !== '' ? ': ' . $error : '.')
            );
        }

        try {
            $payload = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('OpenStreetMap returned invalid JSON.', 0, $exception);
        }

        if (!is_array($payload) || !is_array($payload['elements'] ?? null)) {
            throw new RuntimeException('OpenStreetMap returned an invalid place list.');
        }

        return self::normalizeElements($payload['elements']);
    }

    private static function readCache(): ?array
    {
        if (!is_file(self::CACHE_FILE)) {
            return null;
        }

        $contents = file_get_contents(self::CACHE_FILE);
        if (!is_string($contents)) {
            return null;
        }

        try {
            $cache = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('Ignoring invalid Mati City OpenStreetMap cache: ' . $exception->getMessage());
            return null;
        }

        if (
            !is_array($cache)
            || !is_int($cache['cached_at'] ?? null)
            || !is_array($cache['data'] ?? null)
        ) {
            return null;
        }

        return $cache;
    }

    private static function writeCache(array $places, int $cachedAt): void
    {
        $encoded = json_encode(
            ['cached_at' => $cachedAt, 'data' => $places],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        );
        $temporaryFile = tempnam(dirname(self::CACHE_FILE), 'overpass-');
        if ($temporaryFile === false) {
            throw new RuntimeException('OpenStreetMap cache file could not be created.');
        }

        try {
            if (file_put_contents($temporaryFile, $encoded, LOCK_EX) === false) {
                throw new RuntimeException('OpenStreetMap cache could not be written.');
            }
            if (!rename($temporaryFile, self::CACHE_FILE)) {
                throw new RuntimeException('OpenStreetMap cache could not be saved.');
            }
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    private static function firstTag(array $tags, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($tags[$key]) && is_string($tags[$key]) && trim($tags[$key]) !== '') {
                return trim($tags[$key]);
            }
        }

        return null;
    }

    private static function joinAddressParts(array $parts): ?string
    {
        $parts = array_values(array_filter(
            $parts,
            static function ($part): bool {
                return is_string($part) && trim($part) !== '';
            }
        ));

        return $parts ? implode(', ', $parts) : null;
    }

    private static function validWebsite(?string $website): ?string
    {
        if ($website === null || !filter_var($website, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($website, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $website : null;
    }
}
