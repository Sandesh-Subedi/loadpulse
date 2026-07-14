<?php

namespace App\Domain\Tracking\Services;

final class IngestResult
{
    public function __construct(
        public readonly int $accepted,
        public readonly int $duplicates,
        public readonly int $rejected,
        public readonly float $distanceMeters,
        public readonly bool $recovered,
    ) {}
}
