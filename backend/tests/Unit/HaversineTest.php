<?php

namespace Tests\Unit;

use App\Domain\Tracking\Support\Haversine;
use PHPUnit\Framework\TestCase;

class HaversineTest extends TestCase
{
    public function test_columbus_to_chicago_is_about_444_km(): void
    {
        $meters = Haversine::meters(39.9612, -82.9988, 41.8781, -87.6298);

        // Great-circle distance ~444 km; allow 1% tolerance.
        $this->assertEqualsWithDelta(444000, $meters, 4440);
    }

    public function test_zero_distance_for_identical_points(): void
    {
        $this->assertSame(0.0, Haversine::meters(40.0, -83.0, 40.0, -83.0));
    }

    public function test_tiny_movement_is_meters_not_zero(): void
    {
        // ~11 m of latitude.
        $meters = Haversine::meters(40.0, -83.0, 40.0001, -83.0);

        $this->assertEqualsWithDelta(11.1, $meters, 0.5);
    }

    public function test_symmetry(): void
    {
        $ab = Haversine::meters(32.7767, -96.7970, 33.7490, -84.3880);
        $ba = Haversine::meters(33.7490, -84.3880, 32.7767, -96.7970);

        $this->assertEqualsWithDelta($ab, $ba, 0.001);
    }
}
