<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\Vehicle;
use App\Services\DeviceAssignmentService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * GPS data entry: tokens, the three formats (TrackPro JSON, OsmAnd, Traccar), the simulator,
 * and the rule that the COMPANY always comes from the device's assignment, never from the message.
 * Run with:  php artisan test --filter=GpsIngestTest
 */
class GpsIngestTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Vehicle $vehicle;
    private GpsDevice $device;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->vehicle = Vehicle::factory()->for($this->company)->create();
        $this->device = GpsDevice::factory()->create([
            'imei' => '860000000000001',
            'company_id' => $this->company->id,
            'vehicle_id' => $this->vehicle->id,
            'status' => 'installed',
            'is_simulated' => false,
            'protocol' => 'trackpro_json',
        ]);
        $this->token = $this->device->issueIngestToken();
        $this->device->save();
    }

    private function position(array $overrides = []): array
    {
        return array_merge([
            'imei' => '860000000000001',
            'recorded_at' => now()->subMinute()->toIso8601String(),
            'latitude' => 25.18512,
            'longitude' => 55.27411,
            'speed_kmh' => 64,
            'heading' => 270,
            'ignition' => true,
            'satellites' => 11,
        ], $overrides);
    }

    public function test_trackpro_json_position_is_stored_for_the_devices_company_and_vehicle(): void
    {
        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', $this->position(['company_id' => 999]))
            ->assertOk()->assertJson(['stored' => 1, 'rejected' => 0]);

        $this->assertDatabaseHas('gps_positions', [
            'gps_device_id' => $this->device->id,
            'company_id' => $this->company->id,
            'vehicle_id' => $this->vehicle->id,
            'source' => 'device',
            'heading' => 270,
        ]);
        $this->assertSame(ConnectionStatus::Online, $this->device->fresh()->connectionStatus());
    }

    public function test_several_positions_in_one_request_and_duplicates_are_ignored(): void
    {
        $same = $this->position(['recorded_at' => now()->subMinutes(5)->startOfMinute()->toIso8601String()]);

        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', ['positions' => [
            $same, $same, $this->position(['recorded_at' => now()->subMinutes(4)->startOfMinute()->toIso8601String()]),
        ]])->assertOk()->assertJson(['stored' => 2, 'duplicate' => 1]);

        $this->assertDatabaseCount('gps_positions', 2);
    }

    public function test_wrong_or_missing_token_is_refused(): void
    {
        $this->withToken('tpd_wrong_token_wrong_token_wrong')->postJson('/api/ingest/v1/positions', $this->position())->assertUnauthorized();
        $this->postJson('/api/ingest/v1/positions', $this->position())->assertUnauthorized();
        $this->assertDatabaseCount('gps_positions', 0);
    }

    public function test_a_device_token_cannot_send_positions_for_another_device(): void
    {
        GpsDevice::factory()->create(['imei' => '860000000000002', 'company_id' => $this->company->id, 'status' => 'assigned']);

        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', $this->position(['imei' => '860000000000002']))
            ->assertOk()->assertJson(['stored' => 0, 'rejected' => 1, 'reasons' => ['device_mismatch' => 1]]);
        $this->assertDatabaseCount('gps_positions', 0);
    }

    public function test_impossible_values_are_refused(): void
    {
        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', $this->position(['latitude' => 123]))
            ->assertOk()->assertJson(['rejected' => 1, 'reasons' => ['invalid_latitude' => 1]]);
        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', ['imei' => '860000000000001'])
            ->assertStatus(422)->assertJsonPath('error.code', 'invalid_payload');
        $this->assertDatabaseCount('gps_positions', 0);
    }

    public function test_device_in_stock_is_marked_online_but_its_positions_are_not_stored(): void
    {
        $stock = GpsDevice::factory()->create(['imei' => '860000000000003']);
        $token = $stock->issueIngestToken();
        $stock->save();

        $this->withToken($token)->postJson('/api/ingest/v1/positions', $this->position(['imei' => '860000000000003']))
            ->assertOk()->assertJson(['reasons' => ['device_not_assigned' => 1]]);

        $this->assertDatabaseCount('gps_positions', 0);
        $this->assertNotNull($stock->fresh()->last_seen_at);   // a new device can be tested before lending it
        $this->assertDatabaseHas('ingest_rejections', ['imei' => '860000000000003', 'reason' => 'device_not_assigned']);
    }

    public function test_osmand_traccar_client_format_with_token_in_the_address(): void
    {
        $this->get('/api/ingest/v1/osmand/'.$this->token.'?id=860000000000001&lat=25.2&lon=55.3&timestamp='.now()->subMinute()->timestamp.'&speed=10&bearing=90&batt=80')
            ->assertOk()->assertJson(['stored' => 1]);

        $this->assertDatabaseHas('gps_positions', ['gps_device_id' => $this->device->id, 'speed_kmh' => 18.52, 'heading' => 90]);   // 10 knots = 18.52 km/h
    }

    public function test_traccar_gateway_forward_is_accepted_with_the_gateway_token(): void
    {
        config(['trackpro.ingest.traccar_token' => 'gateway-secret-token-1234567890']);

        $payload = [
            'position' => [
                'protocol' => 'teltonika', 'fixTime' => now()->subMinute()->toIso8601String(),
                'latitude' => 25.1, 'longitude' => 55.2, 'speed' => 20, 'course' => 180,
                'attributes' => ['ignition' => true, 'sat' => 9],
            ],
            'device' => ['uniqueId' => '860000000000001', 'name' => 'Truck'],
        ];

        $this->withToken('wrong')->postJson('/api/ingest/v1/traccar', $payload)->assertUnauthorized();
        $this->withToken('gateway-secret-token-1234567890')->postJson('/api/ingest/v1/traccar', $payload)->assertOk()->assertJson(['stored' => 1]);
        $this->postJson('/api/ingest/v1/traccar?token=gateway-secret-token-1234567890', $payload)->assertOk()->assertJson(['duplicate' => 1]);   // token in the address also works

        $this->assertDatabaseHas('gps_positions', ['gps_device_id' => $this->device->id, 'speed_kmh' => 37.04, 'satellites' => 9, 'company_id' => $this->company->id]);
    }

    public function test_traccar_route_is_off_when_no_gateway_token_is_configured(): void
    {
        config(['trackpro.ingest.traccar_token' => '']);

        $this->withToken('anything-at-all-anything')->postJson('/api/ingest/v1/traccar', ['position' => [], 'device' => []])->assertUnauthorized();
    }

    public function test_unknown_imei_from_the_gateway_is_logged_not_stored(): void
    {
        config(['trackpro.ingest.traccar_token' => 'gateway-secret-token-1234567890']);

        $this->withToken('gateway-secret-token-1234567890')->postJson('/api/ingest/v1/traccar', [
            'position' => ['latitude' => 25.1, 'longitude' => 55.2, 'fixTime' => now()->toIso8601String()],
            'device' => ['uniqueId' => '999999999999999'],
        ])->assertOk()->assertJson(['reasons' => ['unknown_device' => 1]]);

        $this->assertDatabaseHas('ingest_rejections', ['imei' => '999999999999999', 'reason' => 'unknown_device']);
    }

    public function test_history_stays_with_the_old_company_when_a_device_moves(): void
    {
        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', $this->position(['recorded_at' => now()->subMinutes(10)->toIso8601String()]))->assertOk();

        $other = Company::factory()->create();
        app(TenantContext::class)->runAsPlatform(function () use ($other) {
            $service = app(DeviceAssignmentService::class);
            $service->returnToStock($this->device->fresh());
            $service->lend($this->device->fresh(), $other);
        });

        $this->withToken($this->token)->postJson('/api/ingest/v1/positions', $this->position(['recorded_at' => now()->subMinute()->toIso8601String()]))->assertOk();

        $this->assertDatabaseHas('gps_positions', ['company_id' => $this->company->id, 'vehicle_id' => $this->vehicle->id]);
        $this->assertDatabaseHas('gps_positions', ['company_id' => $other->id, 'vehicle_id' => null]);
    }

    public function test_ping_checks_a_device_token(): void
    {
        $this->withToken($this->token)->getJson('/api/ingest/v1/ping')->assertOk()->assertJson(['ok' => true, 'installed_in_vehicle' => true]);
    }

    public function test_simulator_moves_only_installed_demo_devices(): void
    {
        $demo = GpsDevice::factory()->create([
            'imei' => '860000000000011', 'company_id' => $this->company->id,
            'vehicle_id' => Vehicle::factory()->for($this->company)->create()->id,
            'status' => 'installed', 'is_simulated' => true,
        ]);
        GpsDevice::factory()->create(['imei' => '860000000000012', 'is_simulated' => true]);   // in stock: ignored

        $this->artisan('trackpro:simulate')->assertSuccessful();

        $silent = crc32('860000000000011') % 6 === 0;
        $this->assertDatabaseCount('gps_positions', $silent ? 0 : 1);
        if (! $silent) {
            $this->assertDatabaseHas('gps_positions', ['gps_device_id' => $demo->id, 'source' => 'simulated']);
        }
        $this->assertDatabaseMissing('gps_positions', ['gps_device_id' => $this->device->id]);   // real device untouched
    }

    public function test_connection_status_thresholds(): void
    {
        $this->assertSame(ConnectionStatus::Never, ConnectionStatus::fromLastSeen(null));
        $this->assertSame(ConnectionStatus::Online, ConnectionStatus::fromLastSeen(Carbon::now()->subMinutes(2)));
        $this->assertSame(ConnectionStatus::Delayed, ConnectionStatus::fromLastSeen(Carbon::now()->subMinutes(30)));
        $this->assertSame(ConnectionStatus::Offline, ConnectionStatus::fromLastSeen(Carbon::now()->subHours(3)));
    }
}
