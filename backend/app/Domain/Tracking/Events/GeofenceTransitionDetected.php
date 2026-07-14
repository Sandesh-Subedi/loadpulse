<?php

namespace App\Domain\Tracking\Events;

use App\Models\TrackingSession;

class GeofenceTransitionDetected
{
    /**
     * @param  array{fence: string, type: string, at: string, lat: float, lng: float}  $transition
     */
    public function __construct(
        public readonly TrackingSession $session,
        public readonly array $transition,
    ) {}
}
