<?php

namespace App\Support;

class Geo
{
    /** Distance en mètres entre deux points GPS (formule de haversine). */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rayon = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $rayon * asin(min(1, sqrt($a)));
    }

    /** 85 → « 85 m », 1430 → « 1,4 km ». */
    public static function lisible(?float $metres): string
    {
        if ($metres === null) {
            return '';
        }
        if ($metres < 1000) {
            return (int) round($metres).' m';
        }

        return number_format($metres / 1000, 1, ',', ' ').' km';
    }
}
