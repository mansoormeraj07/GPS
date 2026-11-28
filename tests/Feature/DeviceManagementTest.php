<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\DeviceModel;
use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Super Admin: registering GPS devices, SIM cards, lending and installing.
 * Run with:  php artisan test --filter=DeviceManagementTest
 */
class DeviceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private DeviceModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->superAdmin()->create();
        $this->model = DeviceModel::factory()->create(['brand' => 'Teltonika', 'model' => 'FMB920', 'protocol' => 'teltonika']);
    }

    public function test_super_admin_device_pages_open(): void
    {
        $device = GpsDevice::factory()->create(['device_model_id' => $this->model->id, 'protocol' => 'teltonika']);

        $this->actingAs($this->admin)->get('/admin/devices')->assertOk()->assertSee($device->imei);
        $this->actingAs($this->admin)->get('/admin/devices/create')->assertOk();
        $this->actingAs($this->admin)->get('/admin/devices/'.$device->uid)->assertOk()->assertSee('How to connect this device');
        $this->actingAs($this->admin)->get('/admin/device-models')->assertOk()->assertSee('FMB920');
        $this->actingAs($this->admin)->get('/admin/sims')->assertOk();
        $this->actingAs($this->admin)->get('/admin/sims/create')->assertOk();
    }

    public function test_registering_a_device_shows_the_token_once_and_stores_only_its_hash(): void
    {
        $sim = SimCard::factory()->create();

        $response = $this->actingAs($this->admin)->post('/admin/devices', [
            'imei' => '860 123-456 789 012',      // spaces and dashes are removed
            'device_model_id' => $this->model->id,
            'sim_card_id' => $sim->id,
        ]);

        $device = GpsDevice::withoutGlobalScopes()->where('imei', '860123456789012')->firstOrFail();
        $response->assertRedirect('/admin/devices/'.$device->uid)->assertSessionHas('device_token');

        $token = session('device_token');
        $this->assertStringStartsWith('tpd_', $token);
        $this->assertSame(hash('sha256', $token), $device->ingest_token_hash);
        $this->assertSame('in_stock', $device->status->value);
        $this->assertSame('teltonika', $device->protocol);
        $this->assertDatabaseMissing('gps_devices', ['ingest_token_hash' => $token]);   // plain token never stored
    }

    public function test_imei_must_be_unique_and_valid(): void
    {
        GpsDevice::factory()->create(['imei' => '860000000000001']);

        $this->actingAs($this->admin)->post('/admin/devices', ['imei' => '860000000000001', 'device_model_id' => $this->model->id])
            ->assertSessionHasErrors('imei');
        $this->actingAs($this->admin)->post('/admin/devices', ['imei' => '12;DROP', 'device_model_id' => $this->model->id])
            ->assertSessionHasErrors('imei');
    }

    public function test_a_sim_card_cannot_be_in_two_devices(): void
    {
        $sim = SimCard::factory()->create();
        GpsDevice::factory()->create(['sim_card_id' => $sim->id]);

        $this->actingAs($this->admin)->post('/admin/devices', [
            'imei' => '860000000000099', 'device_model_id' => $this->model->id, 'sim_card_id' => $sim->id,
        ])->assertSessionHasErrors('sim_card_id');
    }

    public function test_lend_install_and_return_keep_a_history(): void
    {
        $company = Company::factory()->create();
        $vehicle = Vehicle::factory()->for($company)->create();
        $device = GpsDevice::factory()->create();

        $this->actingAs($this->admin)->post("/admin/devices/{$device->uid}/lend", ['company' => $company->uid])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gps_devices', ['id' => $device->id, 'company_id' => $company->id, 'status' => 'assigned']);

        $this->actingAs($this->admin)->post("/admin/devices/{$device->uid}/install", ['vehicle' => $vehicle->uid])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gps_devices', ['id' => $device->id, 'vehicle_id' => $vehicle->id, 'status' => 'installed']);

        $this->actingAs($this->admin)->post("/admin/devices/{$device->uid}/return")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gps_devices', ['id' => $device->id, 'company_id' => null, 'vehicle_id' => null, 'status' => 'in_stock']);

        $this->assertDatabaseCount('device_assignments', 2);   // lent, installed
        $this->assertDatabaseMissing('device_assignments', ['gps_device_id' => $device->id, 'unassigned_at' => null]);
    }

    public function test_device_cannot_be_installed_in_another_companys_vehicle(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $vehicleB = Vehicle::factory()->for($companyB)->create();
        $device = GpsDevice::factory()->create(['company_id' => $companyA->id, 'status' => 'assigned']);

        $this->actingAs($this->admin)->post("/admin/devices/{$device->uid}/install", ['vehicle' => $vehicleB->uid])
            ->assertSessionHasErrors('device');

        $this->assertDatabaseHas('gps_devices', ['id' => $device->id, 'vehicle_id' => null]);
    }

    public function test_new_token_replaces_the_old_one(): void
    {
        $device = GpsDevice::factory()->create();
        $old = $device->ingest_token_hash;

        $this->actingAs($this->admin)->post("/admin/devices/{$device->uid}/token")->assertSessionHas('device_token');
        $this->assertNotSame($old, $device->fresh()->ingest_token_hash);
    }

    public function test_faulty_device_cannot_be_lent(): void
    {
        $company = Company::factory()->create();
        $device = GpsDevice::factory()->create(['status' => 'faulty']);

        $this->actingAs($this->admin)->post("/admin/devices/{$device->uid}/lend", ['company' => $company->uid])->assertSessionHasErrors('device');
    }

    public function test_company_users_cannot_open_device_administration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/devices')->assertForbidden();
        $this->actingAs($user)->post('/admin/devices', ['imei' => '860000000000555', 'device_model_id' => $this->model->id])->assertForbidden();
    }

    public function test_super_admin_api_registers_a_device_and_returns_its_token_once(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/admin/devices', ['imei' => '860000000000777', 'device_model_id' => $this->model->id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'in_stock')
            ->assertJsonPath('data.connection', 'never');

        $this->assertStringStartsWith('tpd_', $response->json('ingest_token'));
        $this->getJson('/api/v1/admin/devices/'.$response->json('data.id'))->assertOk()->assertJsonMissingPath('ingest_token');
    }

    public function test_device_model_catalogue_accepts_only_known_protocols(): void
    {
        $this->actingAs($this->admin)->post('/admin/device-models', ['brand' => 'Acme', 'model' => 'X1', 'protocol' => 'made_up'])
            ->assertSessionHasErrors('protocol');
        $this->actingAs($this->admin)->post('/admin/device-models', ['brand' => 'Concox', 'model' => 'GT06N', 'protocol' => 'gt06'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('device_models', ['brand' => 'Concox', 'model' => 'GT06N', 'protocol' => 'gt06', 'report_interval_s' => 30]);
    }
}
