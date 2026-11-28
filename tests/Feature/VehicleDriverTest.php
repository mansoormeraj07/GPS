<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\GpsDevice;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Company users: vehicles, drivers, installing devices, assigning drivers – and isolation.
 * Run with:  php artisan test --filter=VehicleDriverTest
 */
class VehicleDriverTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;
    private Company $companyB;
    private User $adminA;
    private Vehicle $vehicleA;
    private Vehicle $vehicleB;
    private GpsDevice $spareA;
    private GpsDevice $spareB;
    private Driver $driverA;
    private Driver $driverB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyA = Company::factory()->create();
        $this->companyB = Company::factory()->create();
        $this->adminA = User::factory()->for($this->companyA)->create();
        $this->vehicleA = Vehicle::factory()->for($this->companyA)->create();
        $this->vehicleB = Vehicle::factory()->for($this->companyB)->create();
        $this->spareA = GpsDevice::factory()->create(['company_id' => $this->companyA->id, 'status' => 'assigned']);
        $this->spareB = GpsDevice::factory()->create(['company_id' => $this->companyB->id, 'status' => 'assigned']);
        $this->driverA = Driver::factory()->for($this->companyA)->create();
        $this->driverB = Driver::factory()->for($this->companyB)->create();
    }

    public function test_company_pages_open(): void
    {
        $this->actingAs($this->adminA)->get('/app/vehicles')->assertOk()->assertSee($this->vehicleA->registration_no)->assertDontSee($this->vehicleB->registration_no);
        $this->actingAs($this->adminA)->get('/app/vehicles/create')->assertOk();
        $this->actingAs($this->adminA)->get('/app/vehicles/'.$this->vehicleA->uid)->assertOk()->assertSee($this->spareA->imei)->assertDontSee($this->spareB->imei);
        $this->actingAs($this->adminA)->get('/app/vehicles/'.$this->vehicleA->uid.'/edit')->assertOk();
        $this->actingAs($this->adminA)->get('/app/drivers')->assertOk()->assertSee($this->driverA->name)->assertDontSee($this->driverB->name);
        $this->actingAs($this->adminA)->get('/app/drivers/create')->assertOk();
        $this->actingAs($this->adminA)->get('/app/drivers/'.$this->driverA->uid.'/edit')->assertOk();
    }

    public function test_add_edit_and_delete_a_vehicle_on_the_web(): void
    {
        $this->actingAs($this->adminA)->post('/app/vehicles', ['registration_no' => 'DXB Q 10101', 'type' => 'van', 'status' => 'active'])
            ->assertSessionHasNoErrors();
        $vehicle = Vehicle::withoutGlobalScopes()->where('registration_no', 'DXB Q 10101')->firstOrFail();
        $this->assertSame($this->companyA->id, $vehicle->company_id);

        $this->actingAs($this->adminA)->put('/app/vehicles/'.$vehicle->uid, ['registration_no' => 'DXB Q 10101', 'name' => 'Van 1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'name' => 'Van 1']);

        $this->actingAs($this->adminA)->delete('/app/vehicles/'.$vehicle->uid)->assertRedirect('/app/vehicles');
        $this->assertSoftDeleted('vehicles', ['id' => $vehicle->id]);
    }

    public function test_install_spare_device_and_assign_driver(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/device", ['device_id' => $this->spareA->uid])
            ->assertOk()->assertJsonPath('data.gps_device.imei', $this->spareA->imei);
        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/driver", ['driver_id' => $this->driverA->uid])
            ->assertOk()->assertJsonPath('data.driver.name', $this->driverA->name);

        $this->assertDatabaseHas('gps_devices', ['id' => $this->spareA->id, 'vehicle_id' => $this->vehicleA->id, 'status' => 'installed']);
        $this->assertDatabaseHas('vehicles', ['id' => $this->vehicleA->id, 'current_driver_id' => $this->driverA->id]);
        $this->assertDatabaseHas('vehicle_assignments', ['vehicle_id' => $this->vehicleA->id, 'driver_id' => $this->driverA->id, 'company_id' => $this->companyA->id, 'unassigned_at' => null]);
    }

    public function test_cannot_install_another_companys_device(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/device", ['device_id' => $this->spareB->uid])->assertNotFound();
        $this->assertDatabaseHas('gps_devices', ['id' => $this->spareB->id, 'vehicle_id' => null]);
    }

    public function test_cannot_install_own_device_in_another_companys_vehicle(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->putJson("/api/v1/vehicles/{$this->vehicleB->uid}/device", ['device_id' => $this->spareA->uid])->assertNotFound();
        $this->actingAs($this->adminA)->post("/app/vehicles/{$this->vehicleB->uid}/device", ['device' => $this->spareA->uid])->assertNotFound();
    }

    public function test_cannot_assign_another_companys_driver(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/driver", ['driver_id' => $this->driverB->uid])->assertNotFound();
        $this->assertDatabaseHas('vehicles', ['id' => $this->vehicleA->id, 'current_driver_id' => null]);
    }

    public function test_driver_api_only_shows_own_drivers(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/drivers')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissing(['name' => $this->driverB->name]);
        $this->getJson('/api/v1/drivers/'.$this->driverB->uid)->assertNotFound();
        $this->patchJson('/api/v1/drivers/'.$this->driverB->uid, ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson('/api/v1/drivers/'.$this->driverB->uid)->assertNotFound();
        $this->assertDatabaseHas('drivers', ['id' => $this->driverB->id, 'name' => $this->driverB->name, 'deleted_at' => null]);
    }

    public function test_a_driver_drives_only_one_vehicle_at_a_time(): void
    {
        $second = Vehicle::factory()->for($this->companyA)->create();
        Sanctum::actingAs($this->adminA);

        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/driver", ['driver_id' => $this->driverA->uid])->assertOk();
        $this->putJson("/api/v1/vehicles/{$second->uid}/driver", ['driver_id' => $this->driverA->uid])->assertOk();

        $this->assertDatabaseHas('vehicles', ['id' => $this->vehicleA->id, 'current_driver_id' => null]);
        $this->assertDatabaseHas('vehicles', ['id' => $second->id, 'current_driver_id' => $this->driverA->id]);
        $this->assertDatabaseCount('vehicle_assignments', 2);
    }

    public function test_installing_a_new_device_moves_the_old_one_to_spare(): void
    {
        $installed = GpsDevice::factory()->create(['company_id' => $this->companyA->id, 'vehicle_id' => $this->vehicleA->id, 'status' => 'installed']);
        Sanctum::actingAs($this->adminA);

        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/device", ['device_id' => $this->spareA->uid])->assertOk();

        $this->assertDatabaseHas('gps_devices', ['id' => $installed->id, 'vehicle_id' => null, 'status' => 'assigned']);
        $this->assertDatabaseHas('gps_devices', ['id' => $this->spareA->id, 'vehicle_id' => $this->vehicleA->id]);
    }

    public function test_viewer_cannot_change_devices_or_drivers(): void
    {
        $viewer = User::factory()->for($this->companyA)->viewer()->create();
        Sanctum::actingAs($viewer);

        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/device", ['device_id' => $this->spareA->uid])->assertForbidden();
        $this->putJson("/api/v1/vehicles/{$this->vehicleA->uid}/driver", ['driver_id' => $this->driverA->uid])->assertForbidden();
        $this->postJson('/api/v1/drivers', ['name' => 'New Driver'])->assertForbidden();
    }

    public function test_deleting_a_vehicle_frees_its_device_and_driver(): void
    {
        $device = GpsDevice::factory()->create(['company_id' => $this->companyA->id, 'vehicle_id' => $this->vehicleA->id, 'status' => 'installed']);
        $this->vehicleA->forceFill(['current_driver_id' => $this->driverA->id])->save();
        Sanctum::actingAs($this->adminA);

        $this->deleteJson('/api/v1/vehicles/'.$this->vehicleA->uid)->assertNoContent();

        $this->assertDatabaseHas('gps_devices', ['id' => $device->id, 'vehicle_id' => null, 'status' => 'assigned']);
        $this->assertSoftDeleted('vehicles', ['id' => $this->vehicleA->id]);
    }

    public function test_driver_licence_must_be_unique_within_the_company_only(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/v1/drivers', ['name' => 'Copy', 'license_no' => $this->driverA->license_no])->assertUnprocessable();
        $this->postJson('/api/v1/drivers', ['name' => 'Other company licence', 'license_no' => $this->driverB->license_no])->assertCreated();
    }
}
