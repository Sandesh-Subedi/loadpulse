<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Company;
use App\Models\Load;
use App\Models\TrackingSession;
use App\Models\Truck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DarkSweepTest extends TestCase
{
    use RefreshDatabase;

    private function makeSession(array $overrides = []): TrackingSession
    {
        $broker = Company::create(['name' => 'B', 'type' => 'broker']);
        $carrier = Company::create(['name' => 'C', 'type' => 'carrier']);
        $truck = Truck::create([
            'carrier_id' => $carrier->id, 'label' => 'Unit 1', 'api_token' => 't-'.uniqid(),
        ]);
        $load = Load::create([
            'broker_id' => $broker->id, 'carrier_id' => $carrier->id,
            'reference' => 'LP-'.uniqid(), 'status' => 'in_transit',
            'origin_city' => 'A', 'destination_city' => 'B',
            'pickup_lat' => 40.0, 'pickup_lng' => -83.0, 'pickup_radius_m' => 2000,
            'delivery_lat' => 41.0, 'delivery_lng' => -84.0, 'delivery_radius_m' => 2000,
        ]);

        return TrackingSession::create(array_merge([
            'load_id' => $load->id,
            'truck_id' => $truck->id,
            'status' => TrackingSession::STATUS_ACTIVE,
            'started_at' => now(),
        ], $overrides));
    }

    public function test_stale_session_is_marked_dark_with_alert(): void
    {
        $session = $this->makeSession(['last_ping_at' => now()->subMinutes(10)]);

        $this->artisan('tracking:sweep-dark')->assertSuccessful();

        $session->refresh();
        $this->assertSame(TrackingSession::STATUS_DARK, $session->status);
        $this->assertSame(1, Alert::where('type', Alert::TYPE_GONE_DARK)->count());
    }

    public function test_fresh_session_is_left_alone(): void
    {
        $session = $this->makeSession(['last_ping_at' => now()->subSeconds(10)]);

        $this->artisan('tracking:sweep-dark')->assertSuccessful();

        $session->refresh();
        $this->assertSame(TrackingSession::STATUS_ACTIVE, $session->status);
        $this->assertSame(0, Alert::count());
    }

    public function test_session_that_never_pinged_is_not_swept(): void
    {
        $session = $this->makeSession(['last_ping_at' => null]);

        $this->artisan('tracking:sweep-dark')->assertSuccessful();

        $this->assertSame(TrackingSession::STATUS_ACTIVE, $session->refresh()->status);
    }
}
