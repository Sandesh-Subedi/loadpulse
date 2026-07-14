<?php

namespace App\Domain\Tracking\Contracts;

use App\Domain\Tracking\DTO\LocationPing;

interface HotLocationStore
{
    /**
     * Store the latest position for a truck, but only if it is newer than
     * what is already stored (out-of-order safety). Returns true if updated.
     */
    public function updateIfNewer(int $truckId, LocationPing $ping): bool;

    /** @return array{lat: float, lng: float, recorded_at: string, speed_mph: ?float, heading: ?int}|null */
    public function latest(int $truckId): ?array;
}
