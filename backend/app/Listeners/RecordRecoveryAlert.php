<?php

namespace App\Listeners;

use App\Domain\Tracking\Events\TruckRecovered;
use App\Models\Alert;

class RecordRecoveryAlert
{
    public function handle(TruckRecovered $event): void
    {
        Alert::create([
            'tracking_session_id' => $event->session->id,
            'type' => Alert::TYPE_RECOVERED,
            'message' => sprintf(
                'Truck %s is back online — history backfilled',
                $event->session->truck->label,
            ),
            'payload' => [
                'lat' => $event->ping->lat,
                'lng' => $event->ping->lng,
                'recorded_at' => $event->ping->recordedAt->toIso8601String(),
            ],
            'created_at' => now(),
        ]);
    }
}
