<?php

namespace App\Domain\Simulation;

use App\Domain\Tracking\Support\Haversine;

/**
 * Six real US freight lanes as waypoint polylines. The simulator moves
 * trucks along these; loads use the endpoints as pickup/delivery geofences.
 */
final class DemoRoutes
{
    /** @return list<array{name: string, origin: string, destination: string, speed_mph: float, start_fraction: float, behavior: string, waypoints: list<array{0: float, 1: float}>}> */
    public static function all(): array
    {
        return [
            [
                'name' => 'I-70/I-65 Columbus → Chicago',
                'origin' => 'Columbus, OH', 'destination' => 'Chicago, IL',
                'speed_mph' => 63.0, 'start_fraction' => 0.93, 'behavior' => 'normal',
                'waypoints' => [
                    [39.9612, -82.9988], [40.2364, -83.3671], [40.7426, -84.1052],
                    [41.0793, -85.1394], [41.2381, -85.8530], [41.4731, -87.0611],
                    [41.5934, -87.3464], [41.8781, -87.6298],
                ],
            ],
            [
                'name' => 'I-20 Dallas → Atlanta',
                'origin' => 'Dallas, TX', 'destination' => 'Atlanta, GA',
                'speed_mph' => 65.0, 'start_fraction' => 0.35, 'behavior' => 'normal',
                'waypoints' => [
                    [32.7767, -96.7970], [32.7360, -96.2753], [32.3513, -95.3011],
                    [32.5252, -93.7502], [32.5093, -92.1193], [32.3526, -90.8779],
                    [32.2988, -90.1848], [32.3643, -88.7037], [33.2098, -87.5692],
                    [33.5186, -86.8104], [33.7490, -84.3880],
                ],
            ],
            [
                'name' => 'I-10 Los Angeles → Phoenix',
                'origin' => 'Los Angeles, CA', 'destination' => 'Phoenix, AZ',
                'speed_mph' => 62.0, 'start_fraction' => 0.55, 'behavior' => 'duplicates',
                'waypoints' => [
                    [34.0522, -118.2437], [34.0633, -117.6509], [33.8303, -116.5453],
                    [33.6178, -114.5883], [33.6639, -114.2299], [33.3703, -112.5838],
                    [33.4484, -112.0740],
                ],
            ],
            [
                'name' => 'I-5 Seattle → Portland',
                'origin' => 'Seattle, WA', 'destination' => 'Portland, OR',
                'speed_mph' => 58.0, 'start_fraction' => 0.20, 'behavior' => 'out_of_order',
                'waypoints' => [
                    [47.6062, -122.3321], [47.2529, -122.4443], [47.0379, -122.9007],
                    [46.7162, -122.9543], [46.1382, -122.9382], [45.6387, -122.6615],
                    [45.5152, -122.6784],
                ],
            ],
            [
                'name' => 'I-95/I-90 Newark → Boston',
                'origin' => 'Newark, NJ', 'destination' => 'Boston, MA',
                'speed_mph' => 60.0, 'start_fraction' => 0.45, 'behavior' => 'goes_dark',
                'waypoints' => [
                    [40.7357, -74.1724], [41.3083, -72.9279], [41.7658, -72.6734],
                    [42.1084, -72.0787], [42.2626, -71.8023], [42.3601, -71.0589],
                ],
            ],
            [
                'name' => 'I-70 Denver → Kansas City',
                'origin' => 'Denver, CO', 'destination' => 'Kansas City, MO',
                'speed_mph' => 66.0, 'start_fraction' => 0.50, 'behavior' => 'teleports',
                'waypoints' => [
                    [39.7392, -104.9903], [39.2639, -103.6922], [39.3061, -102.2695],
                    [39.3958, -101.0524], [38.8792, -99.3268], [38.8403, -97.6114],
                    [39.0473, -95.6752], [39.0997, -94.5786],
                ],
            ],
        ];
    }

    /** Total polyline length in meters. */
    public static function lengthMeters(array $waypoints): float
    {
        $total = 0.0;
        for ($i = 1, $n = count($waypoints); $i < $n; $i++) {
            $total += Haversine::meters(
                $waypoints[$i - 1][0], $waypoints[$i - 1][1],
                $waypoints[$i][0], $waypoints[$i][1],
            );
        }

        return $total;
    }

    /**
     * Position at fraction f (0..1) along the polyline, with the bearing of
     * the current segment.
     *
     * @return array{lat: float, lng: float, heading: int}
     */
    public static function positionAt(array $waypoints, float $fraction): array
    {
        $fraction = max(0.0, min(1.0, $fraction));
        $target = self::lengthMeters($waypoints) * $fraction;
        $walked = 0.0;

        for ($i = 1, $n = count($waypoints); $i < $n; $i++) {
            [$aLat, $aLng] = $waypoints[$i - 1];
            [$bLat, $bLng] = $waypoints[$i];
            $segment = Haversine::meters($aLat, $aLng, $bLat, $bLng);

            if ($walked + $segment >= $target && $segment > 0) {
                $t = ($target - $walked) / $segment;

                return [
                    'lat' => $aLat + ($bLat - $aLat) * $t,
                    'lng' => $aLng + ($bLng - $aLng) * $t,
                    'heading' => self::bearing($aLat, $aLng, $bLat, $bLng),
                ];
            }

            $walked += $segment;
        }

        $last = $waypoints[count($waypoints) - 1];
        $prev = $waypoints[count($waypoints) - 2];

        return [
            'lat' => $last[0],
            'lng' => $last[1],
            'heading' => self::bearing($prev[0], $prev[1], $last[0], $last[1]),
        ];
    }

    private static function bearing(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $dLng = deg2rad($lng2 - $lng1);
        $y = sin($dLng) * cos(deg2rad($lat2));
        $x = cos(deg2rad($lat1)) * sin(deg2rad($lat2))
            - sin(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos($dLng);

        return (int) ((rad2deg(atan2($y, $x)) + 360) % 360);
    }
}
