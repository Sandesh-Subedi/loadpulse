<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tracking\Contracts\HotLocationStore;
use App\Http\Controllers\Controller;
use App\Models\TrackingSession;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly HotLocationStore $hotStore) {}

    /**
     * Everything the live map needs in one call: all trackable sessions,
     * their latest position (hot store, falling back to the denormalized
     * session columns), and load metadata.
     */
    public function overview(): JsonResponse
    {
        $sessions = TrackingSession::query()
            ->whereIn('status', [TrackingSession::STATUS_ACTIVE, TrackingSession::STATUS_DARK])
            ->with(['load_', 'truck', 'driver'])
            ->get();

        $payload = $sessions->map(function (TrackingSession $session) {
            $hot = $this->hotStore->latest($session->truck_id);

            return [
                'session_id' => $session->id,
                'load_id' => $session->load_id,
                'reference' => $session->load_->reference,
                'origin' => $session->load_->origin_city,
                'destination' => $session->load_->destination_city,
                'truck' => $session->truck->label,
                'driver' => $session->driver?->name,
                'status' => $session->status,
                'position' => $hot ?? ($session->last_lat !== null ? [
                    'lat' => $session->last_lat,
                    'lng' => $session->last_lng,
                    'recorded_at' => $session->last_ping_at?->format('Y-m-d H:i:s.v'),
                    'speed_mph' => $session->last_speed_mph,
                    'heading' => $session->last_heading,
                ] : null),
                'last_ping_ago_seconds' => $session->last_ping_at?->diffInSeconds(now()),
                'distance_traveled_mi' => round($session->distance_traveled_m / 1609.344, 1),
                'geofences' => $session->load_->geofences(),
                'geofence_states' => $session->geofence_states,
            ];
        });

        return response()->json(['sessions' => $payload]);
    }
}
