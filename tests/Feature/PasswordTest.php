<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Change password (My account) and "Forgot password?" on the login page.
 * Run with:  php artisan test --filter=PasswordTest
 */
class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'OldPassword123';
    private const NEW = 'NewPassword456';

    private function companyUser(): User
    {
        $company = Company::factory()->create(['status' => 'active']);

        return User::factory()->for($company)->create(['email' => 'driver.boss@a.test', 'password' => self::OLD]);
    }

    // ------------------------------------------------------------ change password

    public function test_change_password_page_opens_for_company_users_and_super_admin(): void
    {
        $this->actingAs($this->companyUser())->get('/account/password')->assertOk()->assertSee('Change password');
        $this->actingAs(User::factory()->superAdmin()->create())->get('/account/password')->assertOk();
    }

    public function test_guests_cannot_open_change_password(): void
    {
        $this->get('/account/password')->assertRedirect('/login');
    }

    public function test_user_changes_password_with_the_current_password(): void
    {
        $user = $this->companyUser();

        $this->actingAs($user)->put('/account/password', [
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertRedirect(route('account.password'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_changed', 'user_id' => $user->id]);
    }

    public function test_wrong_current_password_weak_or_unconfirmed_passwords_are_refused(): void
    {
        $user = $this->companyUser();

        $this->actingAs($user)->put('/account/password', ['current_password' => 'Wrong1234567', 'password' => self::NEW, 'password_confirmation' => self::NEW])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put('/account/password', ['current_password' => self::OLD, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->actingAs($user)->put('/account/password', ['current_password' => self::OLD, 'password' => self::NEW, 'password_confirmation' => 'Different789x'])
            ->assertSessionHasErrors('password');
        $this->actingAs($user)->put('/account/password', ['current_password' => self::OLD, 'password' => self::OLD, 'password_confirmation' => self::OLD])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));   // unchanged
    }

    public function test_topbar_has_a_change_password_link(): void
    {
        $this->actingAs($this->companyUser())->get('/app/dashboard')->assertOk()->assertSee(route('account.password'), false);
    }

    // ------------------------------------------------------------ forgot password

    public function test_login_page_links_to_forgot_password_and_page_opens(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('password.request'), false);
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
    }

    public function test_reset_link_is_emailed_to_an_existing_user(): void
    {
        Notification::fake();
        $user = $this->companyUser();

        $this->post('/forgot-password', ['email' => 'Driver.Boss@A.test'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_or_disabled_emails_get_the_same_answer_and_no_email(): void
    {
        Notification::fake();
        $disabled = $this->companyUser();
        $disabled->forceFill(['is_active' => false])->save();

        $a = $this->post('/forgot-password', ['email' => 'nobody@nowhere.test'])->assertSessionHas('status')->getSession()->get('status');
        $b = $this->post('/forgot-password', ['email' => $disabled->email])->assertSessionHas('status')->getSession()->get('status');

        $this->assertSame($a, $b);   // nobody can test which emails exist
        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token_once(): void
    {
        $user = $this->companyUser();
        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email='.urlencode($user->email))->assertOk()->assertSee('Choose a new password');

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => self::NEW, 'password_confirmation' => self::NEW])
            ->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));

        // The same link does not work a second time
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Another12345', 'password_confirmation' => 'Another12345'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
    }

    public function test_invalid_token_is_refused(): void
    {
        $user = $this->companyUser();

        $this->post('/reset-password', ['token' => 'not-a-real-token', 'email' => $user->email, 'password' => self::NEW, 'password_confirmation' => self::NEW])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_reset_email_uses_the_portal_name(): void
    {
        $user = $this->companyUser();
        $mail = (new ResetPassword('abc'))->toMail($user);

        $this->assertStringContainsString('TrackPro GPS', $mail->subject);
        $this->assertStringContainsString('/reset-password/abc', $mail->actionUrl);
    }
}
