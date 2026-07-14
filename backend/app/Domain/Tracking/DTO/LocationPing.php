<?php

namespace App\Domain\Tracking\DTO;

use Carbon\CarbonImmutable;

/**
 * Canonical, immutable representation of a single GPS ping,
 * regardless of source (mobile app, ELD provider, simulator).
 */
final class LocationPing
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lng,
        public readonly CarbonImmutable $recordedAt,
        public readonly CarbonImmutable $receivedAt,
        public readonly ?float $speedMph = null,
        public readonly ?int $heading = null,
        public readonly ?float $accuracyM = null,
        public readonly string $source = 'mobile',
    ) {}

    /** @return self[] */
    public static function collection(array $rows, CarbonImmutable $receivedAt): array
    {
        return array_map(
            fn (array $row) => new self(
                lat: (float) $row['lat'],
                lng: (float) $row['lng'],
                recordedAt: CarbonImmutable::parse($row['recorded_at']),
                receivedAt: $receivedAt,
                speedMph: isset($row['speed_mph']) ? (float) $row['speed_mph'] : null,
                heading: isset($row['heading']) ? (int) $row['heading'] : null,
                accuracyM: isset($row['accuracy_m']) ? (float) $row['accuracy_m'] : null,
                source: $row['source'] ?? 'mobile',
            ),
            $rows,
        );
    }

    /**
     * Idempotency key. Same device+moment+position => same hash, so
     * provider retries and at-least-once queue delivery cannot duplicate
     * history (unique index backstop in location_events).
     */
    public function dedupHash(int $truckId): string
    {
        return sha1(sprintf(
            '%d|%s|%.7f|%.7f',
            $truckId,
            $this->recordedAt->format('Y-m-d H:i:s.v'),
            $this->lat,
            $this->lng,
        ));
    }

    public function isValid(): bool
    {
        return $this->lat >= -90.0 && $this->lat <= 90.0
            && $this->lng >= -180.0 && $this->lng <= 180.0
            && $this->recordedAt->lessThanOrEqualTo($this->receivedAt->addMinutes(2));
    }
}
