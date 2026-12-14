<?php

require_once __DIR__ . '/../Patterns/Structural/MapAdapter.php';

class MapService
{
    public static function convertCoordinates($latitude, $longitude): array
    {
        return MapAdapter::convert($latitude, $longitude);
    }
}
