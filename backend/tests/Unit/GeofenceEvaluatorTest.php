<?php

namespace Tests\Unit;

use App\Domain\Tracking\DTO\LocationPing;
use App\Domain\Tracking\Services\GeofenceEvaluator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class GeofenceEvaluatorTest extends TestCase
{
    private const FENCE = ['pickup' => ['lat' => 40.0, 'lng' => -83.0, 'radius_m' => 2000]];

    private function ping(float $lat, float $lng, int $secondsOffset): LocationPing
    {
        $t = CarbonImmutable::parse('2026-07-14 12:00:00')->addSeconds($secondsOffset);

        return new LocationPing(lat: $lat, lng: $lng, recordedAt: $t, receivedAt: $t);
    }

    public function test_arrival_fires_only_after_streak(): void
    {
        $evaluator = new GeofenceEvaluator(requiredStreak: 2);

        // One inside ping: no arrival yet (hysteresis).
        $result = $evaluator->evaluate(self::FENCE, null, [$this->ping(40.0, -83.0, 0)]);
        $this->assertCount(0, $result['transitions']);

        // Second consecutive inside ping: arrival fires.
        $result = $evaluator->evaluate(self::FENCE, $result['states'], [$this->ping(40.001, -83.0, 10)]);
        $this->assertCount(1, $result['transitions']);
        $this->assertSame('arrival', $result['transitions'][0]['type']);
        $this->assertSame('pickup', $result['transitions'][0]['fence']);
    }

    public function test_gps_flapping_does_not_fire_repeated_transitions(): void
    {
        $evaluator = new GeofenceEvaluator(requiredStreak: 2);

        // in, out, in, out ... alternating single pings never build a streak.
        $pings = [
            $this->ping(40.0, -83.0, 0),    // inside
            $this->ping(40.05, -83.0, 10),  // outside (~5.5 km)
            $this->ping(40.0, -83.0, 20),   // inside
            $this->ping(40.05, -83.0, 30),  // outside
        ];

        $result = $evaluator->evaluate(self::FENCE, null, $pings);

        $this->assertCount(0, $result['transitions']);
    }

    public function test_departure_after_sustained_exit(): void
    {
        $evaluator = new GeofenceEvaluator(requiredStreak: 2);

        $states = ['pickup' => ['inside' => true, 'streak' => 0]];
        $pings = [
            $this->ping(40.05, -83.0, 0),  // outside 1
            $this->ping(40.06, -83.0, 10), // outside 2 -> departure
        ];

        $result = $evaluator->evaluate(self::FENCE, $states, $pings);

        $this->assertCount(1, $result['transitions']);
        $this->assertSame('departure', $result['transitions'][0]['type']);
        $this->assertFalse($result['states']['pickup']['inside']);
    }

    public function test_state_persists_between_batches(): void
    {
        $evaluator = new GeofenceEvaluator(requiredStreak: 3);

        $r1 = $evaluator->evaluate(self::FENCE, null, [
            $this->ping(40.0, -83.0, 0),
            $this->ping(40.0, -83.0, 10),
        ]);
        $this->assertCount(0, $r1['transitions']);
        $this->assertSame(2, $r1['states']['pickup']['streak']);

        // Third inside ping arrives in the NEXT batch: arrival fires.
        $r2 = $evaluator->evaluate(self::FENCE, $r1['states'], [$this->ping(40.0, -83.0, 20)]);
        $this->assertCount(1, $r2['transitions']);
    }
}
