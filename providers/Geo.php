<?php

namespace App\Providers;

use InvalidArgumentException;

final class Geo
{
    public static function coordinate(mixed $value, int $limit): float
    {
        if ((!is_string($value) && !is_int($value) && !is_float($value))
            || !preg_match('/\A[+-]?\d{1,3}(?:\.\d{1,10})?\z/', (string) $value)) {
            throw new InvalidArgumentException('Coordonnées géographiques invalides.');
        }
        $number = (float) $value;
        if (!is_finite($number) || abs($number) > $limit) {
            throw new InvalidArgumentException('Coordonnées géographiques hors limites.');
        }
        return $number;
    }

    /** Centres approximatifs des villes du catalogue de démonstration, pas des adresses. */
    public static function cityCoordinates(string $city, string $province): ?array
    {
        $key = mb_strtolower(trim($city), 'UTF-8');
        $key = strtr($key, ['é'=>'e','è'=>'e','ê'=>'e','à'=>'a','ô'=>'o','ï'=>'i','ç'=>'c','’'=>"'"]);
        return [
            'QC:montreal' => [45.5017, -73.5673], 'QC:quebec' => [46.8139, -71.2080],
            'QC:laval' => [45.6066, -73.7124], 'QC:longueuil' => [45.5312, -73.5181],
            'QC:sherbrooke' => [45.4042, -71.8929], 'QC:gatineau' => [45.4765, -75.7013],
            'QC:trois-rivieres' => [46.3432, -72.5420], 'QC:levis' => [46.8033, -71.1779],
            'QC:brossard' => [45.4501, -73.4657], 'QC:drummondville' => [45.8803, -72.4843],
            'QC:saguenay' => [48.4281, -71.0679], 'QC:saint-jerome' => [45.7804, -74.0036],
            'ON:toronto' => [43.6532, -79.3832], 'ON:ottawa' => [45.4215, -75.6972],
            'MB:winnipeg' => [49.8951, -97.1384], 'SK:regina' => [50.4452, -104.6189],
            'AB:calgary' => [51.0447, -114.0719], 'AB:edmonton' => [53.5461, -113.4938],
            'BC:vancouver' => [49.2827, -123.1207], 'BC:victoria' => [48.4284, -123.3656],
            'NB:moncton' => [46.0878, -64.7782], 'NS:halifax' => [44.6488, -63.5752],
            'PE:charlottetown' => [46.2382, -63.1311], "NL:st. john's" => [47.5615, -52.7126],
            'NT:yellowknife' => [62.4540, -114.3718], 'NU:iqaluit' => [63.7467, -68.5170],
            'YT:whitehorse' => [60.7212, -135.0568],
        ][strtoupper($province) . ':' . $key] ?? null;
    }

    // Distance à vol d'oiseau, en kilomètres (formule de Haversine).
    public static function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;
        return 6371.0088 * 2 * asin(sqrt(max(0, min(1, $a))));
    }
}
