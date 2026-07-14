<?php

namespace App\Jobs;

use App\Domain\Tracking\DTO\LocationPing;
use App\Domain\Tracking\Services\LocationIngestService;
use App\Models\Truck;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessLocationBatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var int[] seconds between retries */
    public array $backoff = [5, 30, 120];

    public function __construct(
        public readonly int $truckId,
        public readonly array $pings,
        public readonly string $receivedAtIso,
    ) {}

    public function handle(LocationIngestService $service): void
    {
        $truck = Truck::find($this->truckId);
        $session = $truck?->activeSession();

        if ($session === null) {
            // Truck not on a tracked load: drop quietly. Production would
            // count these in a metric - a spike means sessions aren't starting.
            return;
        }

        $service->ingest(
            $session,
            LocationPing::collection($this->pings, CarbonImmutable::parse($this->receivedAtIso)),
        );
    }

    public function failed(Throwable $e): void
    {
        Log::error('Location batch permanently failed', [
            'truck_id' => $this->truckId,
            'ping_count' => count($this->pings),
            'error' => $e->getMessage(),
        ]);
    }
}
