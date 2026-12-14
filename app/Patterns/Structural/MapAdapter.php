<?php

class MapAdapter
{
    public static function convert($latitude, $longitude): array
    {
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            throw new InvalidArgumentException("Invalid coordinates.");
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new InvalidArgumentException("Coordinates out of range.");
        }

        return [
            'lat' => $lat,
            'lng' => $lng
        ];
    }
}
