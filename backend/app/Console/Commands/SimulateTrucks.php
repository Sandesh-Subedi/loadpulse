<?php

namespace App\Console\Commands;

use App\Domain\Simulation\DemoRoutes;
use App\Models\Truck;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Simulated fleet. Deliberately posts through the public HTTP API (not
 * straight into the DB) so every demo exercises the full pipeline:
 * auth -> validation -> queue -> worker -> history/hot store -> alerts.
 *
 * Injects realistic messiness: duplicate pings, out-of-order batches,
 * a truck that goes dark, and a truck that teleports (fraud signal).
 */
class SimulateTrucks extends Command
{
    protected $signature = 'simulate:trucks
        {--target= : Base URL of the ingest API}
        {--tick=2 : Seconds between ticks}
        {--time-scale=10 : Simulated seconds per real second}';

    protected $description = 'Drive the demo fleet along their routes via the public API';

    public function handle(): int
    {
        $target = $this->option('target')
            ?: env('SIMULATOR_TARGET', 'http://localhost:8000');
        $tick = max(1, (int) $this->option('tick'));
        $timeScale = max(1, (int) $this->option('time-scale'));

        $routes = DemoRoutes::all();
        $trucks = Truck::query()->orderBy('id')->limit(count($routes))->get()->values();

        if ($trucks->isEmpty()) {
            $this->error('No trucks found - run the seeder first.');

            return self::FAILURE;
        }

        // Per-truck simulation state.
        $state = [];
        foreach ($trucks as $i => $truck) {
            $route = $routes[$i % count($routes)];
            $state[$truck->id] = [
                'route' => $route,
                'length_m' => DemoRoutes::lengthMeters($route['waypoints']),
                'fraction' => $route['start_fraction'],
                'direction' => 1,
                'last_batch' => null,
                'dark_until' => 0,
                'last_dark_at' => 0,
                'last_teleport_at' => 0,
            ];
        }

        $this->info(sprintf(
            'Simulating %d trucks -> %s (tick %ds, time-scale %dx)',
            $trucks->count(), $target, $tick, $timeScale,
        ));

        while (true) { // @phpstan-ignore-line long-running demo process
            foreach ($trucks as $truck) {
                $this->tickTruck($truck, $state[$truck->id], $target, $tick, $timeScale);
            }

            sleep($tick);
        }
    }

    private function tickTruck(Truck $truck, array &$s, string $target, int $tick, int $timeScale): void
    {
        $now = time();
        $behavior = $s['route']['behavior'];

        // --- Gone-dark behavior: silent for 3 min every ~8 min. ------------
        if ($behavior === 'goes_dark') {
            if ($now < $s['dark_until']) {
                return; // radio silence
            }
            if ($now - $s['last_dark_at'] > 480) {
                $s['dark_until'] = $now + 180;
                $s['last_dark_at'] = $now;
                $this->line("  {$truck->label}: going dark for 180s");

                return;
            }
        }

        // --- Advance along the route (ping-pong at the ends). ---------------
        $metersPerTick = ($s['route']['speed_mph'] * 0.44704) * $tick * $timeScale;
        $s['fraction'] += $s['direction'] * ($metersPerTick / $s['length_m']);

        if ($s['fraction'] >= 1.0) {
            $s['fraction'] = 1.0;
            $s['direction'] = -1; // "next load" back the other way
        } elseif ($s['fraction'] <= 0.0) {
            $s['fraction'] = 0.0;
            $s['direction'] = 1;
        }

        $pos = DemoRoutes::positionAt($s['route']['waypoints'], $s['fraction']);

        // Mild GPS noise (~15 m).
        $lat = $pos['lat'] + (mt_rand(-100, 100) / 1000000) * 0.15;
        $lng = $pos['lng'] + (mt_rand(-100, 100) / 1000000) * 0.15;

        // --- Teleport behavior: one impossible jump every ~7 min. ----------
        if ($behavior === 'teleports' && $now - $s['last_teleport_at'] > 420) {
            $s['last_teleport_at'] = $now;
            $lat += 1.8; // ~125 miles north, instantly
            $this->line("  {$truck->label}: TELEPORT (fraud signal expected)");
        }

        $ping = [
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'recorded_at' => now()->toISOString(),
            'speed_mph' => round($s['route']['speed_mph'] + mt_rand(-40, 40) / 10, 1),
            'heading' => $pos['heading'],
            'accuracy_m' => mt_rand(30, 120) / 10,
            'source' => 'simulator',
        ];

        $batch = [$ping];

        // --- Duplicate behavior: ~30% chance to re-send the previous ping. -
        if ($behavior === 'duplicates' && $s['last_batch'] !== null && mt_rand(1, 100) <= 30) {
            $batch[] = $s['last_batch'][0];
        }

        // --- Out-of-order behavior: newest first, older ping after it. -----
        if ($behavior === 'out_of_order' && $s['last_batch'] !== null && mt_rand(1, 100) <= 30) {
            $batch = [$ping, $s['last_batch'][0]];
        }

        $s['last_batch'] = [$ping];

        try {
            $response = Http::timeout(5)
                ->withToken($truck->api_token)
                ->post("{$target}/api/v1/ingest/locations", ['pings' => $batch]);

            if (!$response->successful()) {
                $this->warn("  {$truck->label}: ingest returned {$response->status()}");
            }
        } catch (\Throwable $e) {
            $this->warn("  {$truck->label}: ingest unreachable ({$e->getMessage()})");
        }
    }
}
