<?php

namespace App\Domain\Tracking\Stores;

use App\Domain\Tracking\Contracts\HotLocationStore;
use App\Domain\Tracking\DTO\LocationPing;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Latest-position store backed by the configured cache (Redis in docker,
 * array driver in tests). Sub-millisecond reads; dashboards never touch
 * the history table for "where is the truck right now".
 */
class CacheHotLocationStore implements HotLocationStore
{
    private const TTL_SECONDS = 3600;

    public function __construct(private readonly Cache $cache) {}

    public function updateIfNewer(int $truckId, LocationPing $ping): bool
    {
        $current = $this->cache->get($this->key($truckId));

        if ($current !== null && $current['recorded_at'] >= $ping->recordedAt->format('Y-m-d H:i:s.v')) {
            return false; // stale, out-of-order ping - keep newer position
        }

        $this->cache->put($this->key($truckId), [
            'lat' => $ping->lat,
            'lng' => $ping->lng,
            'recorded_at' => $ping->recordedAt->format('Y-m-d H:i:s.v'),
            'speed_mph' => $ping->speedMph,
            'heading' => $ping->heading,
        ], self::TTL_SECONDS);

        return true;
    }

    public function latest(int $truckId): ?array
    {
        return $this->cache->get($this->key($truckId));
    }

    private function key(int $truckId): string
    {
        return "truck:{$truckId}:latest_location";
    }
}
