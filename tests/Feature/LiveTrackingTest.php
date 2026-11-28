<?php

namespace Tests\Feature;

use App\Gps\NormalizedPosition;
use App\Gps\PositionIngestor;
use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Live map data, trips, route playback – and company isolation for all of them.
 * Run with:  php artisan test --filter=LiveTrackingTest
 */
class LiveTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private User $adminA;
    private Vehicle $movingA;
    private Vehicle $idleA;
    private Vehicle $offlineA;
    private Vehicle $noDataA;
    private Vehicle $vehicleB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyA = Company::factory()->create(['name' => 'Company A', 'timezone' => 'Asia/Dubai']);
        $this->companyB = Company::factory()->create(['name' => 'Company B']);
        $this->adminA = User::factory()->for($this->companyA)->create();

        $this->movingA = $this->vehicleWithDevice($this->companyA, 'DXB M 11111', '860000000000101');
        $this->idleA = $this->vehicleWithDevice($this->companyA, 'DXB I 22222', '860000000000102');
        $this->offlineA = $this->vehicleWithDevice($this->companyA, 'DXB O 33333', '860000000000103');
        $this->noDataA = $this->vehicleWithDevice($this->companyA, 'DXB N 44444', '860000000000104');
        $this->vehicleB = $this->vehicleWithDevice($this->companyB, 'DXB B 55555', '860000000000201');

        $this->send('860000000000101', now()->subSeconds(30), 55, 'simulated');
        $this->send('860000000000102', now()->subSeconds(30), 0, 'device');
        $this->send('860000000000103', now()->subMinutes(45), 40, 'device');
        $this->send('860000000000201', now()->subSeconds(30), 70, 'device');
    }

    private function vehicleWithDevice(Company $company, string $plate, string $imei): Vehicle
    {
        $vehicle = Vehicle::factory()->for($company)->create(['registration_no' => $plate]);
        GpsDevice::factory()->create(['imei' => $imei, 'company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'status' => 'installed']);

        return $vehicle;
    }

    private function send(string $imei, Carbon $time, float $speed, string $source, float $lat = 25.2): void
    {
        app(PositionIngestor::class)->ingest(
            new NormalizedPosition(imei: $imei, recordedAt: $time->copy()->utc(), latitude: $lat, longitude: 55.3, speedKmh: $speed, heading: 90, ignition: $speed > 0),
            $source,
        );
    }

    public function test_ingest_keeps_only_the_newest_point_as_latest(): void
    {
        $this->send('860000000000101', now()->subMinutes(20), 10, 'simulated', 24.99);   // late, older point

        $this->assertDatabaseHas('vehicle_latest_positions', ['vehicle_id' => $this->movingA->id, 'speed_kmh' => 55]);
        $this->assertDatabaseCount('gps_positions', 5);
    }

    public function test_live_data_shows_only_own_vehicles_with_correct_status_and_source(): void
    {
        $response = $this->actingAs($this->adminA)->getJson('/app/data/live')->assertOk();

        $rows = collect($response->json('vehicles'))->keyBy('registration_no');
        $this->assertCount(4, $rows);
        $this->assertFalse($rows->has('DXB B 55555'));

        $this->assertSame('moving', $rows['DXB M 11111']['status']);
        $this->assertSame('simulated', $rows['DXB M 11111']['source']);
        $this->assertSame('idle', $rows['DXB I 22222']['status']);
        $this->assertSame('device', $rows['DXB I 22222']['source']);
        $this->assertSame('offline', $rows['DXB O 33333']['status']);
        $this->assertSame('offline', $rows['DXB N 44444']['status']);
        $this->assertNull($rows['DXB N 44444']['lat']);

        $response->assertJsonPath('counts.total', 4)
            ->assertJsonPath('counts.moving', 1)
            ->assertJsonPath('counts.idle', 1)
            ->assertJsonPath('counts.offline', 2)
            ->assertJsonPath('counts.simulated', 1);
    }

    public function test_tracking_pages_open(): void
    {
        $this->actingAs($this->adminA)->get('/app/live')->assertOk()->assertSee('Live tracking');
        $this->actingAs($this->adminA)->get('/app/trips')->assertOk();
        $this->actingAs($this->adminA)->get('/app/trips?vehicle='.$this->movingA->uid)->assertOk();
        $this->actingAs($this->adminA)->get('/app/playback')->assertOk();
        $this->actingAs($this->adminA)->get('/app/playback?vehicle='.$this->movingA->uid)->assertOk()->assertSee('data-url', false);
    }

    public function test_trips_and_playback_of_another_companys_vehicle_answer_404(): void
    {
        $this->actingAs($this->adminA)->get('/app/trips?vehicle='.$this->vehicleB->uid)->assertNotFound();
        $this->actingAs($this->adminA)->get('/app/playback?vehicle='.$this->vehicleB->uid)->assertNotFound();
        $this->actingAs($this->adminA)
            ->getJson('/app/data/vehicles/'.$this->vehicleB->uid.'/track?from='.urlencode(now()->subHour()->toIso8601String()).'&to='.urlencode(now()->toIso8601String()))
            ->assertNotFound();
    }

    public function test_track_data_returns_points_and_trips_and_flags_simulated_points(): void
    {
        // A 20-minute drive at 50 km/h, one point per minute
        for ($i = 40; $i >= 20; $i--) {
            $this->send('860000000000101', now()->subMinutes($i), 50, 'simulated', 25.0 + (40 - $i) * 0.0075);
        }

        $response = $this->actingAs($this->adminA)
            ->getJson('/app/data/vehicles/'.$this->movingA->uid.'/track?from='.urlencode(now()->subHour()->toIso8601String()).'&to='.urlencode(now()->toIso8601String()))
            ->assertOk();

        $points = $response->json('points');
        $this->assertCount(22, $points);
        $this->assertSame(1, $points[0][6]);   // simulated flag
        $this->assertGreaterThanOrEqual(1, count($response->json('trips')));
        $this->assertSame('simulated', $response->json('trips.0.source'));
    }

    public function test_playback_is_limited_to_48_hours(): void
    {
        $this->actingAs($this->adminA)
            ->getJson('/app/data/vehicles/'.$this->movingA->uid.'/track?from='.urlencode(now()->subDays(3)->toIso8601String()).'&to='.urlencode(now()->toIso8601String()))
            ->assertUnprocessable();
    }

    public function test_super_admin_live_map_filters_by_company(): void
    {
        $super = User::factory()->superAdmin()->create();

        $this->actingAs($super)->get('/admin/live')->assertOk();
        $this->actingAs($super)->getJson('/admin/data/live')->assertOk()->assertJsonPath('counts.total', 5);
        $this->actingAs($super)->getJson('/admin/data/live?company='.$this->companyB->uid)
            ->assertOk()
            ->assertJsonPath('counts.total', 1)
            ->assertJsonPath('vehicles.0.company', 'Company B');
    }

    public function test_company_users_cannot_use_the_super_admin_live_map(): void
    {
        $this->actingAs($this->adminA)->getJson('/admin/data/live')->assertForbidden();
    }

    public function test_api_live_and_trips_are_company_isolated(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/live')->assertOk()->assertJsonCount(4, 'data')->assertJsonMissing(['registration_no' => 'DXB B 55555']);
        $this->getJson('/api/v1/vehicles/'.$this->movingA->uid.'/trips')->assertOk();
        $this->getJson('/api/v1/vehicles/'.$this->vehicleB->uid.'/trips')->assertNotFound();
    }

    public function test_backfill_creates_simulated_history_only_for_demo_devices(): void
    {
        $demoVehicle = Vehicle::factory()->for($this->companyA)->create();
        $demo = GpsDevice::factory()->create([
            'imei' => '860000000000777', 'company_id' => $this->companyA->id, 'vehicle_id' => $demoVehicle->id,
            'status' => 'installed', 'is_simulated' => true,
        ]);
        GpsDevice::query()->withoutGlobalScopes()->whereKeyNot($demo->id)->update(['is_simulated' => false]);

        $this->artisan('trackpro:simulate', ['--backfill' => 3])->assertSuccessful();

        $this->assertDatabaseHas('gps_positions', ['gps_device_id' => $demo->id, 'source' => 'simulated']);
        $this->assertDatabaseMissing('gps_positions', ['gps_device_id' => $demo->id, 'source' => 'device']);
        $this->assertDatabaseHas('vehicle_latest_positions', ['vehicle_id' => $demoVehicle->id, 'source' => 'simulated']);
    }
}
