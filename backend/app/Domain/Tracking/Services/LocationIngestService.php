<?php

namespace App\Domain\Tracking\Services;

use App\Domain\Tracking\Contracts\HotLocationStore;
use App\Domain\Tracking\Contracts\LocationRepository;
use App\Domain\Tracking\DTO\LocationPing;
use App\Domain\Tracking\Events\GeofenceTransitionDetected;
use App\Domain\Tracking\Events\SuspiciousSpeedDetected;
use App\Domain\Tracking\Events\TruckLocationUpdated;
use App\Domain\Tracking\Events\TruckRecovered;
use App\Domain\Tracking\Support\Haversine;
use App\Models\TrackingSession;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Core ingest pipeline: validate -> dedupe -> order -> persist history ->
 * update hot store -> update session -> geofence -> fraud -> events.
 *
 * Framework-agnostic collaborators (interfaces) keep this fully unit-testable.
 */
class LocationIngestService
{
    public function __construct(
        private readonly LocationRepository $repository,
        private readonly HotLocationStore $hotStore,
        private readonly GeofenceEvaluator $geofences,
        private readonly Dispatcher $events,
        private readonly float $maxPlausibleSpeedMph,
        private readonly float $jitterFloorMeters,
    ) {}

    /**
     * @param  LocationPing[]  $pings
     */
    public function ingest(TrackingSession $session, array $pings): IngestResult
    {
        $valid = array_values(array_filter($pings, fn (LocationPing $p) => $p->isValid()));
        $rejected = count($pings) - count($valid);

        usort($valid, fn (LocationPing $a, LocationPing $b) => $a->recordedAt <=> $b->recordedAt);

        $fresh = $this->repository->filterDuplicates($session, $valid);
        $duplicates = count($valid) - count($fresh);

        if ($fresh === []) {
            return new IngestResult(0, $duplicates, $rejected, 0.0, false);
        }

        // --- Distance + fraud, relative to the last known position. -------
        $lastLat = $session->last_lat;
        $lastLng = $session->last_lng;
        $lastAt = $session->last_ping_at;
        $distanceMeters = 0.0;
        $suspicious = [];

        foreach ($fresh as $ping) {
            if ($lastAt !== null && $ping->recordedAt->lessThanOrEqualTo($lastAt)) {
                continue; // late backfill: keep in history, ignore for motion
            }

            if ($lastLat !== null && $lastLng !== null && $lastAt !== null) {
                $meters = Haversine::meters($lastLat, $lastLng, $ping->lat, $ping->lng);
                $seconds = max($ping->recordedAt->diffInSeconds($lastAt, true), 0);

                if ($meters >= $this->jitterFloorMeters) {
                    $distanceMeters += $meters;
                    $impliedMph = $seconds > 0 ? ($meters / $seconds) * 2.23694 : INF;

                    if ($impliedMph > $this->maxPlausibleSpeedMph) {
                        $suspicious[] = [
                            'ping' => $ping,
                            'implied_mph' => is_finite($impliedMph) ? round($impliedMph, 1) : -1,
                            'jump_meters' => round($meters),
                        ];
                    }
                }
            }

            $lastLat = $ping->lat;
            $lastLng = $ping->lng;
            $lastAt = $ping->recordedAt;
        }

        // --- Persist. ------------------------------------------------------
        $this->repository->insertBatch($session, $fresh);

        $newest = $this->newestOf($fresh);
        $hotUpdated = $this->hotStore->updateIfNewer($session->truck_id, $newest);

        // --- Geofences (chronological, only pings that advance time). ------
        $result = $this->geofences->evaluate(
            $session->load_->geofences(),
            $session->geofence_states,
            $fresh,
        );

        // --- Session state (denormalized current position + recovery). ----
        $wasDark = $session->status === TrackingSession::STATUS_DARK;

        if ($session->last_ping_at === null || $newest->recordedAt->greaterThan($session->last_ping_at)) {
            $session->last_ping_at = $newest->recordedAt;
            $session->last_lat = $newest->lat;
            $session->last_lng = $newest->lng;
            $session->last_speed_mph = $newest->speedMph;
            $session->last_heading = $newest->heading;
        }

        $session->distance_traveled_m = (float) $session->distance_traveled_m + $distanceMeters;
        $session->geofence_states = $result['states'];

        if ($wasDark) {
            $session->status = TrackingSession::STATUS_ACTIVE;
        }

        $session->save();

        // --- Events, only after state is durable. --------------------------
        if ($hotUpdated) {
            $this->events->dispatch(new TruckLocationUpdated($session, $newest));
        }

        if ($wasDark) {
            $this->events->dispatch(new TruckRecovered($session, $newest));
        }

        foreach ($result['transitions'] as $transition) {
            $this->events->dispatch(new GeofenceTransitionDetected($session, $transition));
        }

        foreach ($suspicious as $signal) {
            $this->events->dispatch(new SuspiciousSpeedDetected(
                $session, $signal['ping'], $signal['implied_mph'], $signal['jump_meters'],
            ));
        }

        return new IngestResult(
            accepted: count($fresh),
            duplicates: $duplicates,
            rejected: $rejected,
            distanceMeters: $distanceMeters,
            recovered: $wasDark,
        );
    }

    /** @param  non-empty-list<LocationPing>  $pings */
    private function newestOf(array $pings): LocationPing
    {
        $newest = $pings[0];
        foreach ($pings as $ping) {
            if ($ping->recordedAt->greaterThan($newest->recordedAt)) {
                $newest = $ping;
            }
        }

        return $newest;
    }
}
