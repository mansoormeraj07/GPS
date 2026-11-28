<?php

namespace Tests\Feature;

use App\Alerts\GeofenceMonitor;
use App\Alerts\OfflineMonitor;
use App\Gps\NormalizedPosition;
use App\Gps\PositionIngestor;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Geofence;
use App\Models\GpsDevice;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Geofences, entry/exit alerts, offline notifications – and company isolation for all of them.
 * Run with:  php artisan test --filter=GeofenceAlertTest
 */
class GeofenceAlertTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private User $adminA;
    private User $operatorA;
    private User $viewerA;
    private User $adminB;
    private Vehicle $vehicleA;
    private Vehicle $vehicleB;
    private Geofence $depotA;   // circle, 1 km around 25.2, 55.3

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyA = Company::factory()->create(['name' => 'Company A']);
        $this->companyB = Company::factory()->create(['name' => 'Company B']);
        $this->adminA = User::factory()->for($this->companyA)->create();
        $this->operatorA = User::factory()->for($this->companyA)->operator()->create();
        $this->viewerA = User::factory()->for($this->companyA)->viewer()->create();
        $this->adminB = User::factory()->for($this->companyB)->create();

        $this->vehicleA = $this->vehicleWithDevice($this->companyA, 'DXB A 11111', '860000000000301');
        $this->vehicleB = $this->vehicleWithDevice($this->companyB, 'DXB B 22222', '860000000000302');

        $this->depotA = Geofence::factory()->create(['company_id' => $this->companyA->id, 'name' => 'Depot A',
            'center_lat' => 25.2, 'center_lng' => 55.3, 'radius_m' => 1000]);
        app(GeofenceMonitor::class)->flush();
    }

    private function vehicleWithDevice(Company $company, string $plate, string $imei): Vehicle
    {
        $vehicle = Vehicle::factory()->for($company)->create(['registration_no' => $plate]);
        GpsDevice::factory()->create(['imei' => $imei, 'company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'status' => 'installed']);

        return $vehicle;
    }

    private function send(string $imei, Carbon $time, float $lat, string $source = 'device', float $lng = 55.3): void
    {
        app(PositionIngestor::class)->ingest(
            new NormalizedPosition(imei: $imei, recordedAt: $time->copy()->utc(), latitude: $lat, longitude: $lng, speedKmh: 40, heading: 0, ignition: true),
            $source,
        );
    }

    private function alerts(?Company $company = null)
    {
        return DB::table('alerts')->when($company, fn ($q) => $q->where('company_id', $company->id))->orderBy('id')->get();
    }

    public function test_entry_and_exit_create_alerts_with_the_points_source(): void
    {
        $this->send('860000000000301', now()->subMinutes(10), 25.25);              // outside: first point, state only
        $this->assertCount(0, $this->alerts());

        $this->send('860000000000301', now()->subMinutes(8), 25.2005);             // inside → entry
        $this->send('860000000000301', now()->subMinutes(6), 25.2010);             // still inside → nothing
        $this->send('860000000000301', now()->subMinutes(4), 25.23, 'simulated');  // outside → exit, SIMULATED

        $alerts = $this->alerts($this->companyA);
        $this->assertCount(2, $alerts);
        $this->assertSame('geofence_enter', $alerts[0]->type);
        $this->assertSame('device', $alerts[0]->source);
        $this->assertSame('DXB A 11111 entered Depot A', $alerts[0]->title);
        $this->assertSame('geofence_exit', $alerts[1]->type);
        $this->assertSame('simulated', $alerts[1]->source);   // never labelled as real GPS
        $this->assertEquals($this->depotA->id, $alerts[1]->geofence_id);
    }

    public function test_late_points_and_other_companies_do_not_trigger_alerts(): void
    {
        $this->send('860000000000301', now()->subMinutes(5), 25.25);                // outside
        $this->send('860000000000301', now()->subMinutes(20), 25.2);                // late (older) point inside → ignored
        $this->assertCount(0, $this->alerts());

        // Company B's vehicle drives through Company A's geofence: no alert for anybody
        $this->send('860000000000302', now()->subMinutes(5), 25.25);
        $this->send('860000000000302', now()->subMinutes(3), 25.2);
        $this->assertCount(0, $this->alerts());
    }

    public function test_alert_switches_and_inactive_geofences_are_respected(): void
    {
        $this->depotA->update(['alert_on_enter' => false]);
        $this->send('860000000000301', now()->subMinutes(10), 25.25);
        $this->send('860000000000301', now()->subMinutes(8), 25.2);      // entry, but alerts on entry are off
        $this->send('860000000000301', now()->subMinutes(6), 25.25);     // exit → alert
        $this->assertSame(['geofence_exit'], $this->alerts()->pluck('type')->all());

        $this->depotA->update(['is_active' => false]);
        $this->send('860000000000301', now()->subMinutes(4), 25.2);
        $this->assertCount(1, $this->alerts());
    }

    public function test_polygon_geofence(): void
    {
        Geofence::factory()->polygon(25.3, 55.4)->create(['company_id' => $this->companyA->id, 'name' => 'Zone P']);
        app(GeofenceMonitor::class)->flush();

        $this->send('860000000000301', now()->subMinutes(10), 25.35, 'device', 55.4);
        $this->send('860000000000301', now()->subMinutes(8), 25.30, 'device', 55.4);
        $this->assertSame('DXB A 11111 entered Zone P', $this->alerts()->last()->title);
    }

    public function test_operator_can_create_geofence_viewer_cannot(): void
    {
        $data = ['name' => 'Customer site', 'type' => 'polygon', 'polygon' => json_encode([[25.1, 55.1], [25.1, 55.12], [25.12, 55.12]]),
            'alert_on_enter' => 1, 'alert_on_exit' => 1, 'color' => '#ff0000'];

        $this->actingAs($this->viewerA)->post('/app/geofences', $data)->assertForbidden();
        $this->actingAs($this->operatorA)->post('/app/geofences', $data)->assertRedirect(route('client.geofences.index'));

        $g = Geofence::withoutGlobalScopes()->where('name', 'Customer site')->firstOrFail();
        $this->assertSame($this->companyA->id, $g->company_id);
        $this->assertEqualsWithDelta(25.1, $g->min_lat, 0.0001);   // bounding box filled in
        $this->assertEqualsWithDelta(55.12, $g->max_lng, 0.0001);
    }

    public function test_geofence_validation(): void
    {
        $this->actingAs($this->adminA)->post('/app/geofences', ['name' => 'X', 'type' => 'polygon', 'polygon' => '[[25,55],[25.1,55.1]]'])
            ->assertSessionHasErrors('polygon');
        $this->actingAs($this->adminA)->post('/app/geofences', ['name' => 'X', 'type' => 'circle', 'center_lat' => 95, 'center_lng' => 55, 'radius_m' => 10])
            ->assertSessionHasErrors(['center_lat', 'radius_m']);
        $this->actingAs($this->adminA)->post('/app/geofences', ['name' => 'X', 'type' => 'polygon', 'polygon' => 'not json'])
            ->assertSessionHasErrors('polygon');
    }

    public function test_company_b_cannot_see_or_change_company_a_geofences(): void
    {
        $uid = $this->depotA->uid;
        $this->actingAs($this->adminB)->get("/app/geofences/{$uid}/edit")->assertNotFound();
        $this->actingAs($this->adminB)->put("/app/geofences/{$uid}", ['name' => 'Hacked', 'type' => 'circle', 'center_lat' => 1, 'center_lng' => 1, 'radius_m' => 100])->assertNotFound();
        $this->actingAs($this->adminB)->delete("/app/geofences/{$uid}")->assertNotFound();
        $this->actingAs($this->adminB)->get('/app/geofences')->assertOk()->assertDontSee('Depot A');

        Sanctum::actingAs($this->adminB);
        $this->getJson("/api/v1/geofences/{$uid}")->assertNotFound();
        $this->getJson('/api/v1/geofences')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame('Depot A', $this->depotA->fresh()->name);
    }

    public function test_changing_the_shape_resets_states_without_alerts(): void
    {
        $this->send('860000000000301', now()->subMinutes(10), 25.2);   // inside, state stored
        $this->actingAs($this->adminA)->put("/app/geofences/{$this->depotA->uid}", [
            'name' => 'Depot A', 'type' => 'circle', 'center_lat' => 25.5, 'center_lng' => 55.5, 'radius_m' => 500, 'alert_on_enter' => 1, 'alert_on_exit' => 1,
        ])->assertRedirect();

        $this->assertSame(0, DB::table('geofence_vehicle_states')->count());
        $this->send('860000000000301', now()->subMinutes(8), 25.2);    // now outside the moved circle: first point again, no alert
        $this->assertCount(0, $this->alerts());
    }

    public function test_alerts_are_isolated_per_company(): void
    {
        $this->send('860000000000301', now()->subMinutes(10), 25.25);
        $this->send('860000000000301', now()->subMinutes(8), 25.2);
        $alert = Alert::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($this->adminA)->get('/app/alerts')->assertOk()->assertSee('entered Depot A');
        $this->actingAs($this->adminB)->get('/app/alerts')->assertOk()->assertDontSee('entered Depot A');
        $this->actingAs($this->adminB)->post("/app/alerts/{$alert->uid}/read")->assertNotFound();
        $this->actingAs($this->adminB)->getJson('/app/data/alerts')->assertOk()->assertJsonPath('unread', 0);

        Sanctum::actingAs($this->adminB);
        $this->getJson('/api/v1/alerts')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/alerts/{$alert->uid}/read")->assertNotFound();
        $this->postJson('/api/v1/alerts/read-all')->assertOk()->assertJsonPath('marked', 0);
        $this->assertNull($alert->fresh()->read_at);

        Sanctum::actingAs($this->viewerA);   // every role of the right company may read alerts
        $this->getJson('/api/v1/alerts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.simulated', false);
        $this->postJson("/api/v1/alerts/{$alert->uid}/read")->assertOk();
        $this->assertNotNull($alert->fresh()->read_at);
    }

    public function test_alerts_page_filters_by_vehicle_of_other_company_404(): void
    {
        $this->actingAs($this->adminA)->get('/app/alerts?vehicle='.$this->vehicleB->uid)->assertNotFound();
        $this->actingAs($this->adminA)->get('/app/alerts?vehicle='.$this->vehicleA->uid.'&type=geofence_enter&from=2026-01-01')->assertOk();
    }

    public function test_offline_monitor_alerts_once_and_reports_back_online(): void
    {
        $this->send('860000000000301', now()->subMinutes(45), 25.25, 'simulated');
        $this->send('860000000000302', now()->subMinutes(2), 25.25);

        $result = app(OfflineMonitor::class)->run();
        $this->assertSame(['offline' => 1, 'online' => 0], $result);
        $this->assertSame(['offline' => 0, 'online' => 0], app(OfflineMonitor::class)->run());   // only once per outage

        $alert = $this->alerts($this->companyA)->first();
        $this->assertSame('vehicle_offline', $alert->type);
        $this->assertSame('simulated', $alert->source);
        $this->assertCount(0, $this->alerts($this->companyB));

        $this->send('860000000000301', now()->subMinute(), 25.25, 'simulated');
        $this->assertSame(['offline' => 0, 'online' => 1], app(OfflineMonitor::class)->run());
        $this->assertSame('vehicle_online', $this->alerts($this->companyA)->last()->type);
    }

    public function test_bell_feed_and_pages_render(): void
    {
        $this->send('860000000000301', now()->subMinutes(10), 25.25);
        $this->send('860000000000301', now()->subMinutes(8), 25.2);

        $this->actingAs($this->adminA)->getJson('/app/data/alerts')
            ->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('items.0.simulated', false);
        $this->actingAs($this->adminA)->get('/app/geofences')->assertOk()->assertSee('Depot A');
        $this->actingAs($this->adminA)->get('/app/geofences/create')->assertOk();
        $this->actingAs($this->adminA)->get("/app/geofences/{$this->depotA->uid}/edit")->assertOk();
        $this->actingAs($this->adminA)->post('/app/alerts/read-all')->assertRedirect();
        $this->assertSame(0, Alert::withoutGlobalScopes()->whereNull('read_at')->count());
    }
}
