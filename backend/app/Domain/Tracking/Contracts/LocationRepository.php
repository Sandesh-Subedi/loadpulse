<?php

namespace App\Domain\Tracking\Contracts;

use App\Domain\Tracking\DTO\LocationPing;
use App\Models\TrackingSession;

interface LocationRepository
{
    /**
     * Return only pings not already stored for this session.
     *
     * @param  LocationPing[]  $pings
     * @return LocationPing[]
     */
    public function filterDuplicates(TrackingSession $session, array $pings): array;

    /**
     * Append pings to history in a single batch insert.
     *
     * @param  LocationPing[]  $pings
     */
    public function insertBatch(TrackingSession $session, array $pings): void;
}
