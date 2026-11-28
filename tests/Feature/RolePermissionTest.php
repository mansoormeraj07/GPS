<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Roles inside a company, and the wall between company users and the Super Admin area.
 * Run with:  php artisan test --filter=RolePermissionTest
 */
class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_read_vehicles_but_not_change_them(): void
    {
        $company = Company::factory()->create();
        $viewer = User::factory()->for($company)->viewer()->create();
        $vehicle = Vehicle::factory()->for($company)->create();
        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/vehicles')->assertOk();
        $this->getJson('/api/v1/vehicles/'.$vehicle->uid)->assertOk();
        $this->postJson('/api/v1/vehicles', ['registration_no' => 'DXB V 12345'])->assertForbidden();
        $this->patchJson('/api/v1/vehicles/'.$vehicle->uid, ['name' => 'Changed'])->assertForbidden();
        $this->deleteJson('/api/v1/vehicles/'.$vehicle->uid)->assertForbidden();
    }

    public function test_operator_can_edit_but_not_delete_vehicles(): void
    {
        $company = Company::factory()->create();
        $operator = User::factory()->for($company)->operator()->create();
        $vehicle = Vehicle::factory()->for($company)->create();
        Sanctum::actingAs($operator);

        $this->patchJson('/api/v1/vehicles/'.$vehicle->uid, ['name' => 'Changed'])->assertOk()->assertJsonPath('data.name', 'Changed');
        $this->deleteJson('/api/v1/vehicles/'.$vehicle->uid)->assertForbidden();
    }

    public function test_company_admin_can_delete_vehicles(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create();
        $vehicle = Vehicle::factory()->for($company)->create();
        Sanctum::actingAs($admin);

        $this->deleteJson('/api/v1/vehicles/'.$vehicle->uid)->assertNoContent();
        $this->assertSoftDeleted('vehicles', ['id' => $vehicle->id]);
    }

    public function test_operator_cannot_manage_users(): void
    {
        $company = Company::factory()->create();
        $operator = User::factory()->for($company)->operator()->create();
        Sanctum::actingAs($operator);

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'viewer', 'password' => 'Password1234'])->assertForbidden();
    }

    public function test_company_admin_cannot_deactivate_themselves(): void
    {
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson('/api/v1/users/'.$admin->uid)->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_vehicle_limit_of_the_plan_is_enforced(): void
    {
        $company = Company::factory()->create(['max_vehicles' => 1]);
        $admin = User::factory()->for($company)->create();
        Vehicle::factory()->for($company)->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/vehicles', ['registration_no' => 'DXB L 55555'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('registration_no');
    }

    public function test_company_user_cannot_use_the_super_admin_api(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/admin/companies')->assertForbidden();
        $this->postJson('/api/v1/admin/companies', ['name' => 'Fake'])->assertForbidden();
    }

    public function test_company_user_cannot_open_super_admin_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/companies')->assertForbidden();
    }

    public function test_super_admin_cannot_use_the_company_api_directly(): void
    {
        Sanctum::actingAs(User::factory()->superAdmin()->create());

        $this->getJson('/api/v1/vehicles')->assertForbidden()->assertJsonPath('error.code', 'company_user_required');
    }

    public function test_super_admin_sees_all_companies(): void
    {
        Company::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->superAdmin()->create());

        $this->getJson('/api/v1/admin/companies')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_super_admin_registers_a_company_with_its_first_admin(): void
    {
        Sanctum::actingAs(User::factory()->superAdmin()->create());

        $this->postJson('/api/v1/admin/companies', [
            'name' => 'Desert Rose Transport',
            'max_vehicles' => 25,
            'admin_name' => 'Rose Admin',
            'admin_email' => 'rose@example.com',
            'admin_password' => 'Password1234',
        ])->assertCreated()->assertJsonPath('data.name', 'Desert Rose Transport');

        $company = Company::where('name', 'Desert Rose Transport')->firstOrFail();
        $this->assertDatabaseHas('users', ['email' => 'rose@example.com', 'company_id' => $company->id, 'role' => 'company_admin']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'company.created', 'company_id' => $company->id]);
    }

    public function test_weak_passwords_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->superAdmin()->create());

        $this->postJson('/api/v1/admin/companies', [
            'name' => 'Weak Co',
            'admin_name' => 'Weak',
            'admin_email' => 'weak@example.com',
            'admin_password' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors('admin_password');
    }
}
