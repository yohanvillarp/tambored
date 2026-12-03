<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class Geo
{
    public const LATITUDE_MIN = -13.5;
    public const LATITUDE_MAX = -9.8;
    public const LONGITUDE_MIN = -72.5;
    public const LONGITUDE_MAX = -68.5;
    public const DUPLICATE_RADIUS_METERS = 80.0;

    public static function insideMadreDeDios(float $latitude, float $longitude): bool
    {
        return $latitude >= self::LATITUDE_MIN
            && $latitude <= self::LATITUDE_MAX
            && $longitude >= self::LONGITUDE_MIN
            && $longitude <= self::LONGITUDE_MAX;
    }

    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000.0;
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);
        $a = sin($deltaPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($deltaLambda / 2) ** 2;
        return 2 * $earth * asin(min(1, sqrt($a)));
    }
}
