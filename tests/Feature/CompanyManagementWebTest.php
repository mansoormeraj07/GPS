<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The web pages for company and user management.
 * Run with:  php artisan test --filter=CompanyManagementWebTest
 */
class CompanyManagementWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_pages_open(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $company = Company::factory()->create();

        $this->actingAs($admin)->get('/admin/companies')->assertOk()->assertSee($company->name);
        $this->actingAs($admin)->get('/admin/companies/create')->assertOk();
        $this->actingAs($admin)->get('/admin/companies/'.$company->uid)->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }

    public function test_super_admin_registers_a_company_from_the_web_form(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->post('/admin/companies', [
            'name' => 'Palm Line Couriers',
            'status' => 'trial',
            'timezone' => 'Asia/Dubai',
            'max_vehicles' => 10,
            'max_users' => 5,
            'admin_name' => 'Palm Admin',
            'admin_email' => 'palm@example.com',
            'admin_password' => 'Password1234',
            'admin_password_confirmation' => 'Password1234',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('companies', ['name' => 'Palm Line Couriers', 'slug' => 'palm-line-couriers']);
        $this->assertDatabaseHas('users', ['email' => 'palm@example.com', 'role' => 'company_admin']);
    }

    public function test_super_admin_suspends_and_reactivates_a_company(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $company = Company::factory()->create();

        $this->actingAs($admin)->post('/admin/companies/'.$company->uid.'/suspend')->assertRedirect();
        $this->assertSame('suspended', $company->fresh()->status->value);

        $this->actingAs($admin)->post('/admin/companies/'.$company->uid.'/activate')->assertRedirect();
        $this->assertSame('active', $company->fresh()->status->value);
    }

    public function test_company_admin_adds_and_edits_users_on_the_web(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/app/users')->assertOk();

        $this->actingAs($admin)->post('/app/users', [
            'name' => 'Desk Viewer',
            'email' => 'desk@example.com',
            'role' => 'viewer',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertRedirect('/app/users')->assertSessionHasNoErrors();

        $new = User::where('email', 'desk@example.com')->firstOrFail();
        $this->assertSame($admin->company_id, $new->company_id);

        $this->actingAs($admin)->get('/app/users/'.$new->uid.'/edit')->assertOk();
        $this->actingAs($admin)->put('/app/users/'.$new->uid, [
            'name' => 'Desk Operator',
            'email' => 'desk@example.com',
            'role' => 'operator',
        ])->assertRedirect('/app/users')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $new->id, 'name' => 'Desk Operator', 'role' => 'operator']);
    }

    public function test_user_limit_of_the_plan_is_enforced(): void
    {
        $company = Company::factory()->create(['max_users' => 1]);
        $admin = User::factory()->for($company)->create();

        $this->actingAs($admin)->post('/app/users', [
            'name' => 'One Too Many',
            'email' => 'extra@example.com',
            'role' => 'viewer',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'extra@example.com']);
    }

    public function test_viewer_does_not_see_the_users_page(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)->get('/app/users')->assertForbidden();
        $this->actingAs($viewer)->get('/app/dashboard')->assertOk()->assertDontSee('/app/users');
    }
}
