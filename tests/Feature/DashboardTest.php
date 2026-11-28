<?php

namespace Tests\Feature;

use App\Alerts\AlertService;
use App\Enums\AlertType;
use App\Gps\NormalizedPosition;
use App\Gps\PositionIngestor;
use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Real dashboards (no sample data) – and company isolation on the company dashboard.
 * Run with:  php artisan test --filter=DashboardTest
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private User $viewerA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyA = Company::factory()->create(['name' => 'Company A', 'timezone' => 'Asia/Dubai']);
        $this->companyB = Company::factory()->create(['name' => 'Company B', 'timezone' => 'Asia/Dubai']);
        $this->viewerA = User::factory()->for($this->companyA)->viewer()->create();

        $this->vehicleWithDevice($this->companyA, 'DXB A 70001', '860000000000701', 'simulated');
        Vehicle::factory()->for($this->companyA)->create(['registration_no' => 'DXB A 70002']);   // never reported
        $this->vehicleWithDevice($this->companyB, 'DXB B 80001', '860000000000801', 'device');

        app(AlertService::class)->raise($this->companyA->id, AlertType::VehicleOffline, 'Alert for A only', source: 'simulated', severity: 'warning');
        app(AlertService::class)->raise($this->companyB->id, AlertType::VehicleOffline, 'Secret alert of B', source: 'device', severity: 'warning');
    }

    private function vehicleWithDevice(Company $company, string $plate, string $imei, string $source): void
    {
        $vehicle = Vehicle::factory()->for($company)->create(['registration_no' => $plate]);
        GpsDevice::factory()->create(['imei' => $imei, 'company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'status' => 'installed']);
        $ingest = app(PositionIngestor::class);
        foreach (range(30, 1) as $m) {
            $ingest->ingest(new NormalizedPosition(imei: $imei, recordedAt: Carbon::now('UTC')->subMinutes($m),
                latitude: 25.2, longitude: 55.3 + (30 - $m) * 0.01, speedKmh: 60, heading: 90, ignition: true), $source);
        }
    }

    public function test_company_dashboard_shows_only_own_real_data(): void
    {
        $response = $this->actingAs($this->viewerA)->get('/app/dashboard')->assertOk();

        $response->assertSee('DXB A 70001')->assertSee('DXB A 70002')
            ->assertDontSee('DXB B 80001')
            ->assertSee('Alert for A only')->assertDontSee('Secret alert of B')
            ->assertDontSee('Sample data')
            ->assertSee('simulated demo GPS data');   // A's positions are simulated, so this is labelled

        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['moving']);
        $this->assertSame(1, $stats['offline']);   // the vehicle that never reported
        // ~29 km driven in the last 30 minutes (today + yesterday, in case the test runs just after midnight)
        $this->assertGreaterThan(20, $stats['distance_today'] + $stats['distance_yesterday']);

        $hours = $response->viewData('hourlyActivity');
        $this->assertNotEmpty($hours);
        $this->assertSame(2, $hours[array_key_last($hours)]['moving'] + $hours[array_key_last($hours)]['idle'] + $hours[array_key_last($hours)]['offline']);
    }

    public function test_company_b_sees_its_own_vehicle_as_live_gps(): void
    {
        $adminB = User::factory()->for($this->companyB)->create();
        $response = $this->actingAs($adminB)->get('/app/dashboard')->assertOk();
        $response->assertSee('DXB B 80001')->assertDontSee('DXB A 70001')->assertDontSee('simulated demo GPS data');
        $this->assertSame(1, $response->viewData('stats')['total']);
    }

    public function test_super_admin_dashboard_shows_real_platform_numbers(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $response = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $response->assertSee('Company A')->assertSee('Company B')->assertDontSee('Sample data')->assertDontSee('Emirates Cold Chain');
        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['companies']);
        $this->assertSame(3, $stats['vehicles']);
        $this->assertSame(2, $stats['online']);
        $this->assertSame(1, $stats['offline']);
        $this->assertSame(2, $response->viewData('deviceStats')['by_status'][0]['count']);   // 2 installed
    }

    public function test_dashboard_of_a_company_without_vehicles(): void
    {
        $empty = Company::factory()->create();
        $user = User::factory()->for($empty)->create();
        $this->actingAs($user)->get('/app/dashboard')->assertOk()->assertSee('No vehicles yet');
    }
}
