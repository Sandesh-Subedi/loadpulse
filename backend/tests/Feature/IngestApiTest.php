<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Company;
use App\Models\Load;
use App\Models\LocationEvent;
use App\Models\TrackingSession;
use App\Models\Truck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestApiTest extends TestCase
{
    use RefreshDatabase;

    private Truck $truck;
    private TrackingSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $broker = Company::create(['name' => 'Broker', 'type' => 'broker']);
        $carrier = Company::create(['name' => 'Carrier', 'type' => 'carrier']);

        $this->truck = Truck::create([
            'carrier_id' => $carrier->id,
            'label' => 'Unit 999',
            'api_token' => 'test-token',
        ]);

        $load = Load::create([
            'broker_id' => $broker->id,
            'carrier_id' => $carrier->id,
            'reference' => 'LP-TEST-0001',
            'status' => 'in_transit',
            'origin_city' => 'Columbus, OH',
            'destination_city' => 'Chicago, IL',
            'pickup_lat' => 39.9612, 'pickup_lng' => -82.9988, 'pickup_radius_m' => 2000,
            'delivery_lat' => 41.8781, 'delivery_lng' => -87.6298, 'delivery_radius_m' => 2000,
        ]);

        $this->session = TrackingSession::create([
            'load_id' => $load->id,
            'truck_id' => $this->truck->id,
            'status' => TrackingSession::STATUS_ACTIVE,
            'started_at' => now(),
            'geofence_states' => [
                'pickup' => ['inside' => false, 'streak' => 0],
                'delivery' => ['inside' => false, 'streak' => 0],
            ],
        ]);
    }

    private function ingest(array $pings, string $token = 'test-token')
    {
        return $this->withToken($token)
            ->postJson('/api/v1/ingest/locations', ['pings' => $pings]);
    }

    private function ping(float $lat, float $lng, string $at, array $extra = []): array
    {
        return array_merge([
            'lat' => $lat, 'lng' => $lng, 'recorded_at' => $at, 'speed_mph' => 60,
        ], $extra);
    }

    public function test_accepts_valid_batch_with_202_and_stores_history(): void
    {
        $response = $this->ingest([
            $this->ping(40.1, -83.2, now()->subSeconds(10)->toISOString()),
            $this->ping(40.11, -83.19, now()->toISOString()),
        ]);

        $response->assertStatus(202)->assertJson(['accepted' => 2]);
        $this->assertSame(2, LocationEvent::count());

        $this->session->refresh();
        $this->assertEqualsWithDelta(40.11, $this->session->last_lat, 0.0001);
    }

    public function test_rejects_missing_token_and_bad_token(): void
    {
        $this->postJson('/api/v1/ingest/locations', ['pings' => []])->assertStatus(401);
        $this->ingest([$this->ping(40.0, -83.0, now()->toISOString())], 'wrong')->assertStatus(401);
    }

    public function test_rejects_garbage_coordinates_with_422(): void
    {
        $this->ingest([$this->ping(91.0, -83.0, now()->toISOString())])->assertStatus(422);
        $this->ingest([$this->ping(40.0, 181.0, now()->toISOString())])->assertStatus(422);
    }

    public function test_duplicate_batch_is_idempotent(): void
    {
        $pings = [$this->ping(40.1, -83.2, '2026-07-14T12:00:00Z')];

        $this->ingest($pings)->assertStatus(202);
        $this->ingest($pings)->assertStatus(202); // provider retry

        $this->assertSame(1, LocationEvent::count());
    }

    public function test_out_of_order_batch_keeps_newest_as_current_position(): void
    {
        // Newest ping first, older ping second - arrival order != event order.
        $this->ingest([
            $this->ping(40.2, -83.0, now()->toISOString()),
            $this->ping(40.1, -83.5, now()->subMinute()->toISOString()),
        ])->assertStatus(202);

        $this->session->refresh();
        $this->assertEqualsWithDelta(40.2, $this->session->last_lat, 0.0001);
        $this->assertSame(2, LocationEvent::count()); // both kept in history
    }

    public function test_impossible_jump_creates_fraud_alert(): void
    {
        $this->ingest([$this->ping(40.0, -83.0, now()->subSeconds(30)->toISOString())]);
        // ~180 miles in 30 seconds.
        $this->ingest([$this->ping(42.5, -83.0, now()->toISOString())]);

        $this->assertSame(1, Alert::where('type', Alert::TYPE_FRAUD_SIGNAL)->count());
    }

    public function test_arriving_at_delivery_fires_geofence_alert_once(): void
    {
        // Two consecutive pings inside the delivery fence (streak = 2).
        $this->ingest([$this->ping(41.8781, -87.6298, now()->subSeconds(20)->toISOString())]);
        $this->ingest([$this->ping(41.8785, -87.6295, now()->subSeconds(10)->toISOString())]);
        // A third inside ping must NOT fire a second arrival.
        $this->ingest([$this->ping(41.8787, -87.6290, now()->toISOString())]);

        $this->assertSame(1, Alert::where('type', Alert::TYPE_GEOFENCE_ARRIVAL)->count());
    }

    public function test_dark_session_recovers_on_next_ping(): void
    {
        $this->session->update([
            'status' => TrackingSession::STATUS_DARK,
            'last_ping_at' => now()->subMinutes(10),
            'last_lat' => 40.0,
            'last_lng' => -83.0,
        ]);

        $this->ingest([$this->ping(40.05, -83.0, now()->toISOString())])->assertStatus(202);

        $this->session->refresh();
        $this->assertSame(TrackingSession::STATUS_ACTIVE, $this->session->status);
        $this->assertSame(1, Alert::where('type', Alert::TYPE_RECOVERED)->count());
    }
}
