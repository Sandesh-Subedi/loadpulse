<?php

namespace Database\Seeders;

use App\Domain\Simulation\DemoRoutes;
use App\Models\Company;
use App\Models\Driver;
use App\Models\Load;
use App\Models\TrackingSession;
use App\Models\Truck;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Company::query()->exists()) {
            $this->command?->info('Demo data already seeded - skipping.');

            return;
        }

        $broker = Company::create(['name' => 'Summit Freight Brokerage', 'type' => 'broker']);
        $carrierA = Company::create(['name' => 'Buckeye Carriers LLC', 'type' => 'carrier']);
        $carrierB = Company::create(['name' => 'Cascade Trucking Co', 'type' => 'carrier']);

        $driverNames = [
            'Marcus Webb', 'Elena Vasquez', 'Dale Thornton',
            'Priya Raman', 'Sam Okafor', 'Jess Whitfield',
        ];

        foreach (DemoRoutes::all() as $i => $route) {
            $carrier = $i % 2 === 0 ? $carrierA : $carrierB;
            $unit = 100 + $i + 1;

            $truck = Truck::create([
                'carrier_id' => $carrier->id,
                'label' => "Unit {$unit}",
                // Fixed demo tokens so the simulator and curl examples work
                // out of the box. Real systems generate + rotate these.
                'api_token' => 'demo-token-truck-'.($i + 1),
            ]);

            $driver = Driver::create([
                'carrier_id' => $carrier->id,
                'name' => $driverNames[$i],
                'phone' => sprintf('(614) 555-01%02d', $i + 10),
            ]);

            $first = $route['waypoints'][0];
            $last = $route['waypoints'][count($route['waypoints']) - 1];

            $load = Load::create([
                'broker_id' => $broker->id,
                'carrier_id' => $carrier->id,
                'reference' => sprintf('LP-2026-%04d', 1000 + $i + 1),
                'status' => 'in_transit',
                'origin_city' => $route['origin'],
                'destination_city' => $route['destination'],
                'pickup_lat' => $first[0],
                'pickup_lng' => $first[1],
                'pickup_radius_m' => 2500,
                'delivery_lat' => $last[0],
                'delivery_lng' => $last[1],
                'delivery_radius_m' => 2500,
            ]);

            TrackingSession::create([
                'load_id' => $load->id,
                'truck_id' => $truck->id,
                'driver_id' => $driver->id,
                'status' => TrackingSession::STATUS_ACTIVE,
                'started_at' => now(),
                // Simulator starts mid-route, so pickup fence begins "inside"
                // only for trucks that actually start there (none do).
                'geofence_states' => [
                    'pickup' => ['inside' => false, 'streak' => 0],
                    'delivery' => ['inside' => false, 'streak' => 0],
                ],
            ]);
        }

        $this->command?->info('Seeded 6 trucks, 6 loads, 6 active tracking sessions.');
    }
}
