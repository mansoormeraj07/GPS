<?php

namespace App\Tracking;

/** Small geometry helpers (plain PHP, no database). Coordinates in degrees, WGS84. */
final class Geo
{
    /** Great-circle distance in km (haversine formula). */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371.0 * asin(min(1.0, sqrt($h)));
    }

    public static function insideCircle(float $lat, float $lng, float $centerLat, float $centerLng, float $radiusM): bool
    {
        return self::distanceKm($lat, $lng, $centerLat, $centerLng) * 1000 <= $radiusM;
    }

    /**
     * Is the point inside the polygon? (ray-casting method)
     *
     * @param  array<int, array{0: float, 1: float}>  $polygon  [[lat, lng], ...] at least 3 corners
     */
    public static function insidePolygon(float $lat, float $lng, array $polygon): bool
    {
        $n = count($polygon);
        if ($n < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$latI, $lngI] = [(float) $polygon[$i][0], (float) $polygon[$i][1]];
            [$latJ, $lngJ] = [(float) $polygon[$j][0], (float) $polygon[$j][1]];

            $crosses = ($lngI > $lng) !== ($lngJ > $lng)
                && $lat < ($latJ - $latI) * ($lng - $lngI) / (($lngJ - $lngI) ?: 1e-12) + $latI;
            if ($crosses) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
