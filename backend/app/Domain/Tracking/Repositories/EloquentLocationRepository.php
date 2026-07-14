<?php

namespace App\Domain\Tracking\Repositories;

use App\Domain\Tracking\Contracts\LocationRepository;
use App\Domain\Tracking\DTO\LocationPing;
use App\Models\LocationEvent;
use App\Models\TrackingSession;

class EloquentLocationRepository implements LocationRepository
{
    public function filterDuplicates(TrackingSession $session, array $pings): array
    {
        if ($pings === []) {
            return [];
        }

        $hashes = array_map(
            fn (LocationPing $p) => $p->dedupHash($session->truck_id),
            $pings,
        );

        $existing = LocationEvent::query()
            ->where('tracking_session_id', $session->id)
            ->whereIn('dedup_hash', $hashes)
            ->pluck('dedup_hash')
            ->all();

        $existing = array_flip($existing);
        $seenInBatch = [];
        $fresh = [];

        foreach ($pings as $ping) {
            $hash = $ping->dedupHash($session->truck_id);
            if (isset($existing[$hash]) || isset($seenInBatch[$hash])) {
                continue; // duplicate within DB or within this batch
            }
            $seenInBatch[$hash] = true;
            $fresh[] = $ping;
        }

        return $fresh;
    }

    public function insertBatch(TrackingSession $session, array $pings): void
    {
        if ($pings === []) {
            return;
        }

        $rows = array_map(fn (LocationPing $p) => [
            'tracking_session_id' => $session->id,
            'truck_id' => $session->truck_id,
            'lat' => $p->lat,
            'lng' => $p->lng,
            'speed_mph' => $p->speedMph,
            'heading' => $p->heading,
            'accuracy_m' => $p->accuracyM,
            'source' => $p->source,
            'dedup_hash' => $p->dedupHash($session->truck_id),
            'recorded_at' => $p->recordedAt->format('Y-m-d H:i:s.v'),
            'received_at' => $p->receivedAt->format('Y-m-d H:i:s.v'),
        ], $pings);

        // insertOrIgnore: the unique (session, dedup_hash) index is the
        // race-condition backstop if two workers process the same retry.
        LocationEvent::query()->insertOrIgnore($rows);
    }
}
