<?php

namespace App\Listeners;

use App\Domain\Tracking\Events\TruckWentDark;
use App\Models\Alert;

class RecordDarkAlert
{
    public function handle(TruckWentDark $event): void
    {
        Alert::create([
            'tracking_session_id' => $event->session->id,
            'type' => Alert::TYPE_GONE_DARK,
            'message' => sprintf(
                'Truck %s went dark — last seen %s',
                $event->session->truck->label,
                $event->session->last_ping_at?->diffForHumans() ?? 'never',
            ),
            'payload' => [
                'last_ping_at' => $event->session->last_ping_at?->toIso8601String(),
                'last_lat' => $event->session->last_lat,
                'last_lng' => $event->session->last_lng,
            ],
            'created_at' => now(),
        ]);
    }
}
