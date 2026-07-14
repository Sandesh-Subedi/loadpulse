<?php

namespace App\Domain\Tracking\Events;

use App\Models\TrackingSession;

class TruckWentDark
{
    public function __construct(public readonly TrackingSession $session) {}
}
