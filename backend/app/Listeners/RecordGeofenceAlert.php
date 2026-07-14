<?php

namespace App\Listeners;

use App\Domain\Tracking\Events\GeofenceTransitionDetected;
use App\Models\Alert;

class RecordGeofenceAlert
{
    public function handle(GeofenceTransitionDetected $event): void
    {
        $t = $event->transition;
        $load = $event->session->load_;
        $place = $t['fence'] === 'pickup' ? $load->origin_city : $load->destination_city;
        $verb = $t['type'] === 'arrival' ? 'arrived at' : 'departed';

        Alert::create([
            'tracking_session_id' => $event->session->id,
            'type' => $t['type'] === 'arrival'
                ? Alert::TYPE_GEOFENCE_ARRIVAL
                : Alert::TYPE_GEOFENCE_DEPARTURE,
            'message' => sprintf(
                'Truck %s %s %s (%s stop) — load %s',
                $event->session->truck->label, $verb, $place, $t['fence'], $load->reference,
            ),
            'payload' => $t,
            'created_at' => now(),
        ]);
    }
}
