<?php

namespace Tests\Feature;

use App\Billing\SubscriptionService;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\SubscriptionExpiringNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Plans, subscriptions, vehicle limits and expiry alerts.
 * Run with:  php artisan test --filter=SubscriptionTest
 */
class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private Company $companyA;
    private Company $companyB;
    private User $adminA;
    private Plan $starter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superAdmin = User::factory()->superAdmin()->create();
        $this->companyA = Company::factory()->create(['name' => 'Company A', 'status' => 'active', 'max_vehicles' => 50]);
        $this->companyB = Company::factory()->create(['name' => 'Company B', 'status' => 'active']);
        $this->adminA = User::factory()->for($this->companyA)->create();
        $this->starter = Plan::factory()->create(['code' => 'starter', 'name' => 'Starter', 'max_vehicles' => 2, 'max_users' => 3, 'price_monthly' => 149]);
    }

    private function service(): SubscriptionService
    {
        return app(SubscriptionService::class);
    }

    public function test_super_admin_can_create_and_edit_plans(): void
    {
        $this->actingAs($this->superAdmin)->post('/admin/plans', [
            'code' => 'Business', 'name' => 'Business', 'price_monthly' => 399, 'currency' => 'aed',
            'max_vehicles' => 50, 'max_users' => 10, 'history_days' => 180, 'is_active' => 1,
        ])->assertRedirect(route('admin.plans'));

        $plan = Plan::where('code', 'business')->firstOrFail();   // code is lower-cased
        $this->assertSame('AED', $plan->currency);

        $this->actingAs($this->superAdmin)->put("/admin/plans/{$plan->uid}", [
            'code' => 'business', 'name' => 'Business Plus', 'price_monthly' => 450, 'currency' => 'AED',
            'max_vehicles' => 60, 'max_users' => 12, 'history_days' => 180,
        ])->assertRedirect();
        $this->assertSame('Business Plus', $plan->fresh()->name);
        $this->assertFalse($plan->fresh()->is_active);   // unticked checkbox = off
    }

    public function test_company_users_cannot_manage_plans_or_subscriptions(): void
    {
        $this->actingAs($this->adminA)->get('/admin/plans')->assertForbidden();
        $this->actingAs($this->adminA)->get('/admin/subscriptions')->assertForbidden();
        $this->actingAs($this->adminA)->post('/admin/plans', ['code' => 'x', 'name' => 'x'])->assertForbidden();
        $this->actingAs($this->adminA)->post("/admin/companies/{$this->companyA->uid}/subscriptions", [
            'plan' => $this->starter->uid, 'billing_cycle' => 'monthly', 'starts_on' => now()->toDateString(),
        ])->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $this->getJson('/api/v1/admin/plans')->assertForbidden();
    }

    public function test_assigning_a_plan_copies_limits_to_the_company_and_activates_it(): void
    {
        $this->companyA->update(['status' => CompanyStatus::Suspended]);

        $this->actingAs($this->superAdmin)->post("/admin/companies/{$this->companyA->uid}/subscriptions", [
            'plan' => $this->starter->uid, 'billing_cycle' => 'monthly', 'starts_on' => now('Asia/Dubai')->toDateString(),
        ])->assertRedirect(route('admin.subscriptions.company', $this->companyA));

        $company = $this->companyA->fresh();
        $this->assertSame(2, $company->max_vehicles);
        $this->assertSame(3, $company->max_users);
        $this->assertSame(CompanyStatus::Active, $company->status);

        $sub = Subscription::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();
        $this->assertSame('active', $sub->status->value);
        $this->assertEquals(149, (float) $sub->price);
        $this->assertSame(now('Asia/Dubai')->addMonth()->subDay()->toDateString(), $sub->ends_on->toDateString());
    }

    public function test_a_new_plan_replaces_the_old_subscription(): void
    {
        $first = $this->service()->assign($this->companyA, $this->starter, ['billing_cycle' => 'monthly']);
        $business = Plan::factory()->create(['max_vehicles' => 20]);
        $second = $this->service()->assign($this->companyA, $business, ['billing_cycle' => 'yearly', 'vehicle_limit' => 25]);

        $this->assertSame('replaced', $first->fresh()->status->value);
        $this->assertSame('active', $second->fresh()->status->value);
        $this->assertSame(25, $this->companyA->fresh()->max_vehicles);   // special limit wins over the plan
    }

    public function test_vehicle_limit_from_the_subscription_is_enforced(): void
    {
        $this->service()->assign($this->companyA, $this->starter, ['billing_cycle' => 'monthly']);   // 2 vehicles
        Vehicle::factory()->count(2)->for($this->companyA)->create();

        $this->actingAs($this->adminA)->post('/app/vehicles', ['registration_no' => 'DXB X 99999', 'type' => 'car'])
            ->assertSessionHasErrors('registration_no');
        $this->assertSame(2, Vehicle::withoutGlobalScopes()->where('company_id', $this->companyA->id)->count());
    }

    public function test_renew_extends_from_the_current_end_date(): void
    {
        $end = now('Asia/Dubai')->addDays(16)->startOfDay();
        $sub = $this->service()->assign($this->companyA, $this->starter, [
            'billing_cycle' => 'monthly', 'starts_on' => now('Asia/Dubai')->subDays(14)->toDateString(), 'ends_on' => $end->toDateString(),
        ]);
        $sub->forceFill(['last_alert_days' => 14])->save();

        $renewed = $this->service()->renew($sub->fresh());
        // continues the day after the old end date, for one month
        $this->assertSame($end->copy()->addDay()->addMonth()->subDay()->toDateString(), $renewed->ends_on->toDateString());
        $this->assertNull($renewed->last_alert_days);   // warnings start again
    }

    public function test_expiry_warnings_are_sent_once_at_14_7_and_1_days(): void
    {
        Notification::fake();
        $this->companyA->update(['contact_email' => 'boss@a.test']);
        $sub = $this->service()->assign($this->companyA, $this->starter, [
            'billing_cycle' => 'custom', 'starts_on' => now('Asia/Dubai')->subDays(10)->toDateString(), 'ends_on' => now('Asia/Dubai')->addDays(10)->toDateString(),
        ]);

        $this->service()->checkExpiries();                     // 10 days left → the 14-day warning
        $this->service()->checkExpiries();                     // same day again → nothing new
        $this->assertSame(14, $sub->fresh()->last_alert_days);
        $this->assertSame(1, $this->countAlerts($this->companyA, 'subscription_expiring'));

        $this->service()->checkExpiries(now()->addDays(4));    // 6 days left → the 7-day warning
        $this->service()->checkExpiries(now()->addDays(9));    // 1 day left → the 1-day warning
        $this->assertSame(1, $sub->fresh()->last_alert_days);
        $this->assertSame(3, $this->countAlerts($this->companyA, 'subscription_expiring'));

        Notification::assertSentTo($this->adminA, SubscriptionExpiringNotification::class);
        Notification::assertSentOnDemand(SubscriptionExpiringNotification::class);
        $this->assertSame(0, $this->countAlerts($this->companyB));   // nothing for other companies
    }

    public function test_expired_subscription_makes_company_past_due_then_suspended_after_grace_period(): void
    {
        Notification::fake();
        $sub = $this->service()->assign($this->companyA, $this->starter, [
            'billing_cycle' => 'custom', 'starts_on' => now('Asia/Dubai')->subDays(40)->toDateString(), 'ends_on' => now('Asia/Dubai')->subDay()->toDateString(),
        ]);

        $this->service()->checkExpiries();
        $this->assertSame('expired', $sub->fresh()->status->value);
        $this->assertSame(CompanyStatus::PastDue, $this->companyA->fresh()->status);

        // Users can still log in during the grace period
        $this->actingAs($this->adminA)->get('/app/dashboard')->assertOk();

        $this->service()->checkExpiries(now()->addDays(SubscriptionService::GRACE_DAYS + 1));
        $this->assertSame(CompanyStatus::Suspended, $this->companyA->fresh()->status);
        $this->assertSame(1, $this->countAlerts($this->companyA, 'company_suspended'));
    }

    public function test_due_warning_logic(): void
    {
        $s = $this->service();
        $this->assertNull($s->dueWarning(30, null));
        $this->assertSame(14, $s->dueWarning(14, null));
        $this->assertSame(14, $s->dueWarning(9, null));
        $this->assertNull($s->dueWarning(9, 14));
        $this->assertSame(7, $s->dueWarning(7, 14));
        $this->assertSame(1, $s->dueWarning(0, 7));
        $this->assertSame(1, $s->dueWarning(1, null));    // missed earlier ones: only the most urgent
        $this->assertNull($s->dueWarning(0, 1));
    }

    public function test_client_sees_only_own_subscription(): void
    {
        $this->service()->assign($this->companyA, $this->starter, ['billing_cycle' => 'monthly']);
        $other = Plan::factory()->create(['name' => 'Secret Enterprise']);
        $this->service()->assign($this->companyB, $other, ['billing_cycle' => 'yearly']);

        $this->actingAs($this->adminA)->get('/app/subscription')
            ->assertOk()->assertSee('Starter')->assertDontSee('Secret Enterprise');

        Sanctum::actingAs($this->adminA);
        $this->getJson('/api/v1/subscription')->assertOk()->assertJsonPath('data.plan.code', 'starter');
    }

    public function test_super_admin_pages_render(): void
    {
        $sub = $this->service()->assign($this->companyA, $this->starter, ['billing_cycle' => 'monthly']);

        $this->actingAs($this->superAdmin)->get('/admin/plans')->assertOk()->assertSee('Starter');
        $this->actingAs($this->superAdmin)->get('/admin/subscriptions')->assertOk()->assertSee('Company A');
        $this->actingAs($this->superAdmin)->get("/admin/companies/{$this->companyA->uid}/subscription")->assertOk()->assertSee('Current subscription');
        $this->actingAs($this->superAdmin)->get("/admin/subscriptions/{$sub->uid}/edit")->assertOk();
        $this->actingAs($this->superAdmin)->post("/admin/subscriptions/{$sub->uid}/cancel")->assertRedirect();
        $this->assertSame(CompanyStatus::Cancelled, $this->companyA->fresh()->status);
    }

    public function test_plan_in_use_cannot_be_deleted(): void
    {
        $this->service()->assign($this->companyA, $this->starter, ['billing_cycle' => 'monthly']);
        $this->actingAs($this->superAdmin)->delete("/admin/plans/{$this->starter->uid}")->assertSessionHas('error');
        $this->assertDatabaseHas('plans', ['id' => $this->starter->id]);
    }

    private function countAlerts(Company $company, ?string $type = null): int
    {
        return DB::table('alerts')->where('company_id', $company->id)->when($type, fn ($q) => $q->where('type', $type))->count();
    }
}
