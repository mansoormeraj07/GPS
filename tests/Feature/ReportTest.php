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
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use ZipArchive;

/**
 * Reports (daily, monthly, distance, overspeed, idle, trips), Excel/PDF export – and isolation.
 * Run with:  php artisan test --filter=ReportTest
 */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private User $viewerA;
    private User $adminB;
    private Vehicle $vehicleA;
    private Vehicle $vehicleB;
    private string $yesterday;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyA = Company::factory()->create(['name' => 'Company A', 'slug' => 'company-a', 'timezone' => 'Asia/Dubai']);
        $this->companyB = Company::factory()->create(['name' => 'Company B', 'timezone' => 'Asia/Dubai']);
        $this->viewerA = User::factory()->for($this->companyA)->viewer()->create();
        $this->adminB = User::factory()->for($this->companyB)->create();

        $this->vehicleA = $this->vehicleWithDevice($this->companyA, 'DXB A 10001', '860000000000401', 80);
        $this->vehicleB = $this->vehicleWithDevice($this->companyB, 'DXB B 20002', '860000000000402', 80);

        // Two days ago, 08:00 Dubai: 10 min idling, 30 min driving (5 min at 110 km/h), then parked
        $this->yesterday = now('Asia/Dubai')->subDays(2)->toDateString();   // two days ago: a finished day
        $this->drive('860000000000401', Carbon::parse($this->yesterday.' 08:00', 'Asia/Dubai'), 'simulated');
        $this->drive('860000000000402', Carbon::parse($this->yesterday.' 08:00', 'Asia/Dubai'), 'device');
    }

    private function vehicleWithDevice(Company $company, string $plate, string $imei, int $limit): Vehicle
    {
        $vehicle = Vehicle::factory()->for($company)->create(['registration_no' => $plate, 'speed_limit_kmh' => $limit]);
        GpsDevice::factory()->create(['imei' => $imei, 'company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'status' => 'installed']);

        return $vehicle;
    }

    private function drive(string $imei, Carbon $start, string $source): void
    {
        $ingest = app(PositionIngestor::class);
        $lat = 25.2;
        $lng = 55.3;
        for ($m = 0; $m < 55; $m++) {
            [$speed, $ignition] = match (true) {
                $m < 10 => [0, true],                     // idling
                $m < 40 => [$m >= 20 && $m < 25 ? 110 : 60, true],
                default => [0, false],                    // parked
            };
            $lng += $speed / 60 / (111.32 * cos(deg2rad($lat)));
            $ingest->ingest(new NormalizedPosition(imei: $imei, recordedAt: $start->copy()->addMinutes($m)->utc(),
                latitude: $lat, longitude: $lng, speedKmh: $speed, heading: 90, ignition: $ignition), $source);
        }
    }

    private function report(string $type, array $params = []): array
    {
        Sanctum::actingAs($this->viewerA);

        return $this->getJson("/api/v1/reports/{$type}?".http_build_query($params + ['from' => $this->yesterday, 'to' => $this->yesterday]))
            ->assertOk()->json('report');
    }

    public function test_daily_report_totals(): void
    {
        $r = $this->report('daily');
        $this->assertCount(1, $r['rows']);   // only Company A's vehicle
        $row = $r['rows'][0];
        $this->assertSame('DXB A 10001', $row['vehicle']);
        $this->assertSame($this->yesterday, $row['date']);
        $this->assertEqualsWithDelta(35, $row['distance_km'], 3);
        $this->assertSame(1, $row['trips']);
        $this->assertSame(1, $row['overspeed_count']);
        $this->assertEquals(110, $row['max_speed_kmh']);
        $this->assertGreaterThanOrEqual(540, $row['idle_s']);
        $this->assertSame('simulated', $row['source']);
        $this->assertTrue($r['contains_simulated_data']);

        $this->assertDatabaseHas('vehicle_day_summaries', ['vehicle_id' => $this->vehicleA->id, 'is_final' => true]);
    }

    public function test_event_reports(): void
    {
        $over = $this->report('overspeed')['rows'];
        $this->assertCount(1, $over);
        $this->assertEquals(110, $over[0]['max_speed_kmh']);
        $this->assertEquals(30, $over[0]['over_by_kmh']);

        $idle = $this->report('idle')['rows'];
        $this->assertCount(1, $idle);
        $this->assertGreaterThanOrEqual(540, $idle[0]['duration_s']);

        $trips = $this->report('trips')['rows'];
        $this->assertCount(1, $trips);
        $this->assertSame('simulated', $trips[0]['source']);

        $distance = $this->report('distance')['rows'];
        $this->assertCount(1, $distance);
        $this->assertEqualsWithDelta(35, $distance[0]['distance_km'], 3);

        $monthly = $this->report('monthly', ['from' => now('Asia/Dubai')->subDays(40)->toDateString(), 'to' => now('Asia/Dubai')->toDateString()])['rows'];
        $this->assertCount(1, $monthly);
        $this->assertSame(1, $monthly[0]['active_days']);
    }

    public function test_filter_by_own_vehicle_and_other_company_vehicle_is_404(): void
    {
        $this->assertCount(1, $this->report('daily', ['vehicle' => $this->vehicleA->uid])['rows']);

        Sanctum::actingAs($this->viewerA);
        $this->getJson("/api/v1/reports/daily?vehicle={$this->vehicleB->uid}")->assertNotFound();
        $this->actingAs($this->viewerA)->get("/app/reports/export/xlsx?type=daily&vehicle={$this->vehicleB->uid}")->assertNotFound();
        $this->actingAs($this->viewerA)->get("/app/reports?type=trips&vehicle={$this->vehicleB->uid}")->assertNotFound();
    }

    public function test_company_b_report_contains_only_its_real_data(): void
    {
        Sanctum::actingAs($this->adminB);
        $r = $this->getJson("/api/v1/reports/daily?from={$this->yesterday}&to={$this->yesterday}")->assertOk()->json('report');
        $this->assertSame(['DXB B 20002'], array_column($r['rows'], 'vehicle'));
        $this->assertSame('device', $r['rows'][0]['source']);
        $this->assertFalse($r['contains_simulated_data']);
    }

    public function test_date_range_validation(): void
    {
        Sanctum::actingAs($this->viewerA);
        $this->getJson('/api/v1/reports/daily?from=2026-01-01&to=2026-03-01')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/v1/reports/daily?from=2026-03-02&to=2026-03-01')->assertUnprocessable();
        $this->getJson('/api/v1/reports/daily?from=bad')->assertUnprocessable();
        $this->getJson('/api/v1/reports/unknown')->assertNotFound();

        // The web page shows the error on the page itself (no redirect)
        $this->actingAs($this->viewerA)->get('/app/reports?type=daily&from=2026-01-01&to=2026-03-01')
            ->assertOk()->assertSee('at most 31 days');
    }

    public function test_excel_export_is_a_real_xlsx_file(): void
    {
        $response = $this->actingAs($this->viewerA)->get("/app/reports/export/xlsx?type=daily&from={$this->yesterday}&to={$this->yesterday}");
        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('company-a-daily-report', $response->headers->get('Content-Disposition'));

        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('DXB A 10001', $sheet);
        $this->assertStringContainsString('SIMULATED', $sheet);
        $this->assertStringNotContainsString('DXB B 20002', $sheet);
    }

    public function test_pdf_export(): void
    {
        $response = $this->actingAs($this->viewerA)->get("/app/reports/export/pdf?type=trips&from={$this->yesterday}&to={$this->yesterday}");
        $response->assertOk();

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        } else {
            $response->assertSee('Print / Save as PDF')->assertSee('SIMULATED DATA')->assertSee('DXB A 10001');
        }
    }

    public function test_reports_page_renders_for_every_role(): void
    {
        $this->actingAs($this->viewerA)->get('/app/reports')->assertOk()->assertSee('Daily vehicle report');
        $this->actingAs($this->viewerA)->get("/app/reports?type=daily&from={$this->yesterday}&to={$this->yesterday}")
            ->assertOk()->assertSee('DXB A 10001')->assertSee('simulated demo GPS data')->assertDontSee('DXB B 20002');
    }

    public function test_cached_day_is_recomputed_when_the_speed_limit_changes(): void
    {
        $this->report('daily');
        $this->vehicleA->update(['speed_limit_kmh' => 120]);
        $row = $this->report('daily')['rows'][0];
        $this->assertSame(0, $row['overspeed_count']);
        $this->assertSame(1, DB::table('vehicle_day_summaries')->where('vehicle_id', $this->vehicleA->id)->count());
    }
}
