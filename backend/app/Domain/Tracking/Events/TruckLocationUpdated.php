<?php

namespace App\Domain\Tracking\Events;

use App\Domain\Tracking\DTO\LocationPing;
use App\Models\TrackingSession;

class TruckLocationUpdated
{
    public function __construct(
        public readonly TrackingSession $session,
        public readonly LocationPing $ping,
    ) {}
}
