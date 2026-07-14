<?php

namespace App\Domain\Tracking\Events;

use App\Domain\Tracking\DTO\LocationPing;
use App\Models\TrackingSession;

class SuspiciousSpeedDetected
{
    public function __construct(
        public readonly TrackingSession $session,
        public readonly LocationPing $ping,
        public readonly float $impliedMph,
        public readonly float $jumpMeters,
    ) {}
}
