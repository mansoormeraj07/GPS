<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Login, logout, passwords, sessions and tokens.
 * Run with:  php artisan test --filter=AuthenticationTest
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_passwords_are_stored_as_hashes(): void
    {
        $user = User::factory()->create(['password' => 'MyPassword123']);

        $this->assertNotSame('MyPassword123', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('MyPassword123', $user->getRawOriginal('password')));
    }

    public function test_login_page_opens(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/app/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_company_admin_logs_in_and_lands_on_the_client_dashboard(): void
    {
        $user = User::factory()->create(['email' => 'admin@a.test', 'password' => 'Password1234']);

        $this->post('/login', ['email' => 'admin@a.test', 'password' => 'Password1234'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertRedirect('/app/dashboard');
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_super_admin_lands_on_the_admin_dashboard(): void
    {
        User::factory()->superAdmin()->create(['email' => 'boss@trackpro.test', 'password' => 'Password1234']);

        $this->post('/login', ['email' => 'boss@trackpro.test', 'password' => 'Password1234']);
        $this->get('/')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'admin@a.test', 'password' => 'Password1234']);

        $this->post('/login', ['email' => 'admin@a.test', 'password' => 'WrongPassword1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_wrong_attempts(): void
    {
        User::factory()->create(['email' => 'admin@a.test', 'password' => 'Password1234']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@a.test', 'password' => 'WrongPassword1']);
        }

        // Even the correct password is refused until the wait time is over
        $this->post('/login', ['email' => 'admin@a.test', 'password' => 'Password1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_of_a_suspended_company_cannot_log_in(): void
    {
        $company = Company::factory()->suspended()->create();
        User::factory()->for($company)->create(['email' => 'admin@s.test', 'password' => 'Password1234']);

        $this->post('/login', ['email' => 'admin@s.test', 'password' => 'Password1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabled_users_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['email' => 'off@a.test', 'password' => 'Password1234']);

        $this->post('/login', ['email' => 'off@a.test', 'password' => 'Password1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspending_a_company_blocks_users_who_are_already_logged_in(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create();

        $this->actingAs($user)->get('/app/dashboard')->assertOk();

        $company->update(['status' => 'suspended']);

        // fresh() = load the user again from the database, as a real next request would
        $this->actingAs($user->fresh())->get('/app/dashboard')->assertRedirect('/login');
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    /* ---------------- API tokens ---------------- */

    public function test_api_login_returns_a_token_that_works(): void
    {
        User::factory()->create(['email' => 'api@a.test', 'password' => 'Password1234']);

        $token = $this->postJson('/api/v1/auth/login', ['email' => 'api@a.test', 'password' => 'Password1234', 'device_name' => 'tests'])
            ->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user' => ['id', 'email', 'role', 'company']])
            ->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'api@a.test');
    }

    public function test_api_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'api@a.test', 'password' => 'Password1234']);

        $this->postJson('/api/v1/auth/login', ['email' => 'api@a.test', 'password' => 'Nope12345678', 'device_name' => 'tests'])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_credentials');
    }

    public function test_api_without_token_is_rejected(): void
    {
        $this->getJson('/api/v1/vehicles')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_api_token_stops_working_after_logout(): void
    {
        $user = User::factory()->create(['email' => 'api@a.test', 'password' => 'Password1234']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'api@a.test', 'password' => 'Password1234', 'device_name' => 'tests'])->json('token');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_api_token_of_a_suspended_company_is_refused(): void
    {
        $company = Company::factory()->create();
        User::factory()->for($company)->create(['email' => 'api@a.test', 'password' => 'Password1234']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'api@a.test', 'password' => 'Password1234', 'device_name' => 'tests'])->json('token');

        $company->update(['status' => 'suspended']);

        $this->withToken($token)->getJson('/api/v1/vehicles')->assertForbidden()->assertJsonPath('error.code', 'company_suspended');
    }
}
