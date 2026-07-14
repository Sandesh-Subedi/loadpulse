<?php

namespace App\Domain\Tracking\Support;

final class Haversine
{
    private const EARTH_RADIUS_M = 6371000.0;

    /** Great-circle distance in meters between two coordinates. */
    public static function meters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_M * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function miles(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        return self::meters($lat1, $lng1, $lat2, $lng2) / 1609.344;
    }
}
