<?php

namespace App\Domain\Tracking\Services;

use App\Domain\Tracking\DTO\LocationPing;
use App\Domain\Tracking\Support\Haversine;

/**
 * Stateful circular-geofence evaluation with hysteresis.
 *
 * A transition only fires after N consecutive pings agree (streak), so GPS
 * jitter at a dock cannot flap arrive/depart. State is persisted on the
 * tracking session between batches.
 */
class GeofenceEvaluator
{
    public function __construct(private readonly int $requiredStreak = 2) {}

    /**
     * @param  array<string, array{lat: float, lng: float, radius_m: int}>  $geofences
     * @param  array<string, array{inside: bool, streak: int}>|null  $states
     * @param  LocationPing[]  $pings  chronologically sorted
     * @return array{transitions: list<array{fence: string, type: string, at: string, lat: float, lng: float}>, states: array}
     */
    public function evaluate(array $geofences, ?array $states, array $pings): array
    {
        $states ??= [];
        $transitions = [];

        foreach ($geofences as $name => $fence) {
            $state = $states[$name] ?? ['inside' => false, 'streak' => 0];

            foreach ($pings as $ping) {
                $isInside = Haversine::meters(
                    $ping->lat, $ping->lng, $fence['lat'], $fence['lng'],
                ) <= $fence['radius_m'];

                if ($isInside === $state['inside']) {
                    $state['streak'] = 0; // agreement with current state resets counter
                    continue;
                }

                $state['streak']++;

                if ($state['streak'] >= $this->requiredStreak) {
                    $state['inside'] = $isInside;
                    $state['streak'] = 0;
                    $transitions[] = [
                        'fence' => $name,
                        'type' => $isInside ? 'arrival' : 'departure',
                        'at' => $ping->recordedAt->toIso8601String(),
                        'lat' => $ping->lat,
                        'lng' => $ping->lng,
                    ];
                }
            }

            $states[$name] = $state;
        }

        return ['transitions' => $transitions, 'states' => $states];
    }
}
