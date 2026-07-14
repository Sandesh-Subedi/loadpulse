<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Load;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function show(Load $load): JsonResponse
    {
        $session = $load->trackingSession()->with(['truck', 'driver'])->firstOrFail();

        return response()->json([
            'session_id' => $session->id,
            'load_id' => $load->id,
            'reference' => $load->reference,
            'status' => $session->status,
            'truck' => $session->truck->label,
            'driver' => $session->driver?->name,
            'position' => $session->last_lat !== null ? [
                'lat' => $session->last_lat,
                'lng' => $session->last_lng,
                'recorded_at' => $session->last_ping_at?->format('Y-m-d H:i:s.v'),
                'speed_mph' => $session->last_speed_mph,
                'heading' => $session->last_heading,
            ] : null,
            'distance_traveled_mi' => round($session->distance_traveled_m / 1609.344, 1),
            'geofences' => $load->geofences(),
            'geofence_states' => $session->geofence_states,
        ]);
    }

    /**
     * Breadcrumb trail. Cursor-paginated by recorded_at; capped page size
     * because "give me everything" on a 250M-row table is how outages start.
     */
    public function history(Request $request, Load $load): JsonResponse
    {
        $validated = $request->validate([
            'after' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $session = $load->trackingSession()->firstOrFail();

        $query = $session->locationEvents()
            ->orderBy('recorded_at')
            ->limit($validated['limit'] ?? 500);

        if (isset($validated['after'])) {
            $query->where('recorded_at', '>', $validated['after']);
        }

        $points = $query->get(['lat', 'lng', 'speed_mph', 'heading', 'recorded_at']);

        return response()->json([
            'points' => $points,
            'next_cursor' => $points->last()?->recorded_at?->format('Y-m-d H:i:s.v'),
        ]);
    }
}
