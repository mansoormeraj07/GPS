<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\GpsPosition;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * =====================================================================
 *  THE MOST IMPORTANT TESTS IN TRACKPRO GPS
 *  Company A must never see or change Company B's data – not even by
 *  typing Company B's IDs into the API or the browser address bar.
 * =====================================================================
 * Run with:  php artisan test --filter=TenantIsolationTest
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private User $adminA;
    private User $adminB;
    private Vehicle $vehicleA;
    private Vehicle $vehicleB;
    private GpsPosition $positionB;
    private GpsDevice $deviceB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->companyA = Company::factory()->create(['name' => 'Company A']);
        $this->companyB = Company::factory()->create(['name' => 'Company B']);

        $this->adminA = User::factory()->for($this->companyA)->create();
        $this->adminB = User::factory()->for($this->companyB)->create();

        $this->vehicleA = Vehicle::factory()->for($this->companyA)->create(['registration_no' => 'DXB A 11111']);
        $this->vehicleB = Vehicle::factory()->for($this->companyB)->create(['registration_no' => 'DXB B 22222']);

        $deviceA = GpsDevice::factory()->create(['company_id' => $this->companyA->id, 'vehicle_id' => $this->vehicleA->id, 'status' => 'installed']);
        $this->deviceB = GpsDevice::factory()->create(['company_id' => $this->companyB->id, 'vehicle_id' => $this->vehicleB->id, 'status' => 'installed']);

        GpsPosition::factory()->create(['company_id' => $this->companyA->id, 'gps_device_id' => $deviceA->id, 'vehicle_id' => $this->vehicleA->id, 'recorded_at' => now()->subMinutes(5)]);
        $this->positionB = GpsPosition::factory()->create(['company_id' => $this->companyB->id, 'gps_device_id' => $this->deviceB->id, 'vehicle_id' => $this->vehicleB->id, 'recorded_at' => now()->subMinutes(5)]);
    }

    /* ---------------- Vehicles (API) ---------------- */

    public function test_vehicle_list_only_contains_own_company_vehicles(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/vehicles')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.registration_no', 'DXB A 11111')
            ->assertJsonMissing(['registration_no' => 'DXB B 22222']);
    }

    public function test_adding_company_id_to_the_url_does_not_show_other_company_vehicles(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/vehicles?company_id='.$this->companyB->id.'&search=DXB')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing(['registration_no' => 'DXB B 22222']);
    }

    public function test_cannot_read_other_company_vehicle_by_changing_the_id(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/vehicles/'.$this->vehicleB->uid)
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found')
            ->assertJsonMissing(['registration_no' => 'DXB B 22222']);
    }

    public function test_cannot_update_other_company_vehicle(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->putJson('/api/v1/vehicles/'.$this->vehicleB->uid, ['name' => 'Hacked'])
            ->assertNotFound();

        $this->assertDatabaseMissing('vehicles', ['id' => $this->vehicleB->id, 'name' => 'Hacked']);
    }

    public function test_cannot_delete_other_company_vehicle(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->deleteJson('/api/v1/vehicles/'.$this->vehicleB->uid)->assertNotFound();

        $this->assertDatabaseHas('vehicles', ['id' => $this->vehicleB->id, 'deleted_at' => null]);
    }

    public function test_cannot_create_a_vehicle_inside_another_company(): void
    {
        Sanctum::actingAs($this->adminA);

        $response = $this->postJson('/api/v1/vehicles', [
            'registration_no' => 'DXB X 99999',
            'company_id' => $this->companyB->id,   // attempt to place it in Company B
        ])->assertCreated();

        $this->assertDatabaseHas('vehicles', ['registration_no' => 'DXB X 99999', 'company_id' => $this->companyA->id]);
        $this->assertDatabaseMissing('vehicles', ['registration_no' => 'DXB X 99999', 'company_id' => $this->companyB->id]);
        $response->assertJsonMissingPath('data.company_id');
    }

    public function test_same_plate_number_is_allowed_in_two_different_companies(): void
    {
        Sanctum::actingAs($this->adminA);

        // Company B already has DXB B 22222 – Company A may still use it (unique per company)
        $this->postJson('/api/v1/vehicles', ['registration_no' => 'DXB B 22222'])->assertCreated();
    }

    /* ---------------- GPS positions (API) ---------------- */

    public function test_cannot_read_gps_history_of_other_company_vehicle(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/vehicles/'.$this->vehicleB->uid.'/positions')->assertNotFound();
    }

    public function test_cannot_read_other_company_gps_point_by_guessing_its_number(): void
    {
        Sanctum::actingAs($this->adminA);

        // Position numbers are sequential, so they are easy to guess. The answer must still be 404.
        $this->getJson('/api/v1/positions/'.$this->positionB->id)->assertNotFound();
    }

    public function test_latest_positions_only_contains_own_vehicles(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/positions/latest')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.vehicle_id', $this->vehicleA->uid);
    }

    public function test_own_gps_history_is_returned(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/vehicles/'.$this->vehicleA->uid.'/positions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.source', 'simulated');
    }

    /* ---------------- GPS devices (API) ---------------- */

    public function test_cannot_see_other_company_gps_device(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/gps-devices')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/gps-devices/'.$this->deviceB->uid)->assertNotFound();
    }

    public function test_device_secrets_are_never_returned(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/gps-devices')
            ->assertOk()
            ->assertJsonMissingPath('data.0.ingest_token_hash')
            ->assertJsonMissingPath('data.0.device_password');
    }

    /* ---------------- Users (API and web) ---------------- */

    public function test_user_list_only_contains_own_company_users(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing(['email' => $this->adminB->email]);
    }

    public function test_cannot_read_or_change_other_company_user_by_id(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/users/'.$this->adminB->uid)->assertNotFound();
        $this->patchJson('/api/v1/users/'.$this->adminB->uid, ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson('/api/v1/users/'.$this->adminB->uid)->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $this->adminB->id, 'name' => $this->adminB->name, 'is_active' => true]);
    }

    public function test_web_page_for_other_company_user_returns_404(): void
    {
        $this->actingAs($this->adminA)
            ->get('/app/users/'.$this->adminB->uid.'/edit')
            ->assertNotFound();

        $this->actingAs($this->adminA)
            ->put('/app/users/'.$this->adminB->uid, ['name' => 'Hacked', 'email' => $this->adminB->email, 'role' => 'viewer'])
            ->assertNotFound();

        $this->assertDatabaseMissing('users', ['id' => $this->adminB->id, 'name' => 'Hacked']);
    }

    public function test_company_admin_cannot_create_a_super_admin(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/v1/users', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'role' => 'super_admin',
            'password' => 'Password1234',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_new_user_is_always_created_in_the_admins_own_company(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/v1/users', [
            'name' => 'New Operator',
            'email' => 'new.operator@example.com',
            'role' => 'operator',
            'password' => 'Password1234',
            'company_id' => $this->companyB->id,
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'new.operator@example.com', 'company_id' => $this->companyA->id]);
    }

    /* ---------------- The safety net itself ---------------- */

    public function test_queries_return_nothing_when_no_company_is_selected(): void
    {
        // Outside a request no company context is set: the scope must fail closed.
        $this->assertSame(0, Vehicle::count());
        $this->assertSame(0, GpsPosition::count());
        $this->assertDatabaseCount('vehicles', 2);   // the rows do exist
    }
}
