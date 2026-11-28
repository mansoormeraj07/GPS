<?php

namespace App\Billing;

use App\Alerts\AlertService;
use App\Enums\AlertType;
use App\Enums\CompanyStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionExpiringNotification;
use App\Support\Audit;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Everything about company subscriptions (Super Admin actions + the daily expiry check).
 *
 * Rules:
 *  - A company has at most ONE active subscription. Giving a new one marks the old one "replaced".
 *  - The subscription's vehicle/user limits are COPIED to the company (companies.max_vehicles /
 *    max_users), which the app already enforces when vehicles and users are added.
 *  - Expiry warnings at 14, 7 and 1 day(s) before the end date (in-app alert + email).
 *  - After the end date: subscription "expired", company "past due" (users can still log in).
 *  - GRACE_DAYS after the end date: company "suspended" (users can no longer log in).
 */
class SubscriptionService
{
    public const WARNING_DAYS = [14, 7, 1];

    public const GRACE_DAYS = 14;

    public function __construct(private TenantContext $tenant, private AlertService $alerts) {}

    /** Give a company a (new) plan. Any current active subscription is marked "replaced". */
    public function assign(Company $company, Plan $plan, array $data, ?int $byUserId = null): Subscription
    {
        return $this->tenant->runAsPlatform(fn () => DB::transaction(function () use ($company, $plan, $data, $byUserId) {
            $cycle = $data['billing_cycle'] ?? 'monthly';
            $starts = Carbon::parse($data['starts_on'] ?? now($company->timezone ?: 'UTC')->toDateString())->startOfDay();
            $ends = isset($data['ends_on']) ? Carbon::parse($data['ends_on'])->startOfDay() : $this->defaultEnd($starts, $cycle);

            Subscription::where('company_id', $company->id)
                ->where('status', SubscriptionStatus::Active->value)
                ->update(['status' => SubscriptionStatus::Replaced->value, 'updated_at' => now()]);

            $subscription = new Subscription([
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'billing_cycle' => $cycle,
                'starts_on' => $starts->toDateString(),
                'ends_on' => $ends->toDateString(),
                'vehicle_limit' => (int) ($data['vehicle_limit'] ?? $plan->max_vehicles),
                'user_limit' => (int) ($data['user_limit'] ?? $plan->max_users),
                'price' => $data['price'] ?? $plan->priceFor($cycle),
                'currency' => $plan->currency,
                'notes' => $data['notes'] ?? null,
                'created_by' => $byUserId,
            ]);
            $subscription->company_id = $company->id;
            $subscription->save();

            $this->syncCompany($company, $subscription, $plan);
            Audit::log('subscription.assigned', $subscription, [
                'plan' => $plan->code, 'ends_on' => $subscription->ends_on->toDateString(),
                'vehicle_limit' => $subscription->vehicle_limit, 'user_limit' => $subscription->user_limit,
            ], companyId: $company->id, userId: $byUserId);

            return $subscription;
        }));
    }

    /** Extend the current subscription by one billing period (or to a given date). */
    public function renew(Subscription $subscription, ?string $newEndsOn = null, ?int $byUserId = null): Subscription
    {
        return $this->tenant->runAsPlatform(fn () => DB::transaction(function () use ($subscription, $newEndsOn, $byUserId) {
            $company = Company::findOrFail($subscription->company_id);
            $today = now($company->timezone ?: 'UTC')->toDateString();

            // An expired subscription restarts from today; an active one continues from its end date.
            // Dates are compared as text (Y-m-d), so the company's time zone cannot shift them.
            $from = $subscription->ends_on->toDateString() < $today
                ? Carbon::parse($today)->subDay()
                : Carbon::parse($subscription->ends_on->toDateString());
            $ends = $newEndsOn ? Carbon::parse($newEndsOn)->startOfDay() : $this->defaultEnd($from->copy()->addDay(), $subscription->billing_cycle);

            $subscription->fill([
                'ends_on' => $ends->toDateString(),
                'status' => SubscriptionStatus::Active,
                'last_alert_days' => null,
                'cancelled_at' => null,
            ])->save();

            $this->syncCompany($company, $subscription, $subscription->plan);
            Audit::log('subscription.renewed', $subscription, ['ends_on' => $ends->toDateString()], companyId: $company->id, userId: $byUserId);

            return $subscription;
        }));
    }

    /** Change limits, dates, price or notes of a subscription (Super Admin). */
    public function update(Subscription $subscription, array $data, ?int $byUserId = null): Subscription
    {
        return $this->tenant->runAsPlatform(function () use ($subscription, $data, $byUserId) {
            $subscription->fill(array_intersect_key($data, array_flip(['starts_on', 'ends_on', 'vehicle_limit', 'user_limit', 'price', 'notes', 'billing_cycle'])));
            if ($subscription->isDirty('ends_on')) {
                $subscription->last_alert_days = null;   // new end date = new warnings
            }
            $changes = array_keys($subscription->getDirty());
            $subscription->save();

            if ($subscription->status === SubscriptionStatus::Active) {
                $this->syncCompany(Company::findOrFail($subscription->company_id), $subscription, $subscription->plan);
            }
            Audit::log('subscription.updated', $subscription, ['fields' => $changes], companyId: $subscription->company_id, userId: $byUserId);

            return $subscription;
        });
    }

    /** Stop a subscription now. The company becomes "cancelled" (users can no longer log in). */
    public function cancel(Subscription $subscription, ?int $byUserId = null): void
    {
        $this->tenant->runAsPlatform(function () use ($subscription, $byUserId) {
            $subscription->fill(['status' => SubscriptionStatus::Cancelled, 'cancelled_at' => now()])->save();
            Company::whereKey($subscription->company_id)->update(['status' => CompanyStatus::Cancelled->value]);
            Audit::log('subscription.cancelled', $subscription, companyId: $subscription->company_id, userId: $byUserId);
        });
    }

    /**
     * Daily check (php artisan trackpro:check-subscriptions). Safe to run many times a day:
     * every warning is sent only once per subscription period.
     *
     * @return array{warned:int, expired:int, suspended:int}
     */
    public function checkExpiries(?Carbon $now = null): array
    {
        $now ??= now();
        $result = ['warned' => 0, 'expired' => 0, 'suspended' => 0];

        $this->tenant->runAsPlatform(function () use ($now, &$result) {
            // 1. Active subscriptions: warnings and expiry
            Subscription::with('plan')->where('status', SubscriptionStatus::Active->value)
                ->chunkById(200, function ($subs) use ($now, &$result) {
                    foreach ($subs as $sub) {
                        $company = Company::find($sub->company_id);
                        if (! $company) {
                            continue;
                        }
                        $daysLeft = $sub->daysLeft($company->timezone, $now);

                        if ($daysLeft < 0) {
                            $this->expire($sub, $company);
                            $result['expired']++;
                        } elseif (($threshold = $this->dueWarning($daysLeft, $sub->last_alert_days)) !== null) {
                            $this->warn($sub, $company, $daysLeft);
                            $sub->forceFill(['last_alert_days' => $threshold])->save();
                            $result['warned']++;
                        }
                    }
                });

            // 2. Past-due companies whose grace period is over → suspended
            // (loaded first, because the loop changes the status it selects on)
            Company::where('status', CompanyStatus::PastDue->value)->orderBy('id')->get()->each(function (Company $company) use ($now, &$result) {
                $last = Subscription::where('company_id', $company->id)->orderByDesc('ends_on')->first();
                if (! $last || $last->status !== SubscriptionStatus::Expired) {
                    return;
                }
                if ($last->daysLeft($company->timezone, $now) < -self::GRACE_DAYS) {
                    $company->update(['status' => CompanyStatus::Suspended]);
                    $this->alerts->raise($company->id, AlertType::CompanySuspended, 'Account suspended',
                        "The subscription ended on {$last->ends_on->format('d M Y')} and was not renewed within ".self::GRACE_DAYS.' days.',
                        severity: 'critical', data: ['subscription' => $last->uid]);
                    Audit::log('company.suspended', $company, ['reason' => 'subscription_expired'], companyId: $company->id);
                    $result['suspended']++;
                }
            });
        });

        return $result;
    }

    /** Which warning (14/7/1) is due now, or null. Each one is sent once; a missed day still gets the next one. */
    public function dueWarning(int $daysLeft, ?int $lastSent): ?int
    {
        $due = null;
        foreach (self::WARNING_DAYS as $threshold) {   // 14, 7, 1
            if ($daysLeft <= $threshold) {
                $due = $threshold;                       // smallest threshold reached
            }
        }

        return $due !== null && ($lastSent === null || $lastSent > $due) ? $due : null;
    }

    /** Copy limits to the company and set its status from the subscription. */
    private function syncCompany(Company $company, Subscription $subscription, ?Plan $plan): void
    {
        $today = now($company->timezone ?: 'UTC')->toDateString();
        $status = $company->status;

        if ($subscription->ends_on->toDateString() >= $today) {   // still valid today (text comparison of Y-m-d dates)
            $status = $plan?->is_trial ? CompanyStatus::Trial : CompanyStatus::Active;
        }

        $company->forceFill([
            'max_vehicles' => $subscription->vehicle_limit,
            'max_users' => $subscription->user_limit,
            'status' => $status,
        ])->save();
    }

    private function expire(Subscription $sub, Company $company): void
    {
        $sub->forceFill(['status' => SubscriptionStatus::Expired])->save();

        if (in_array($company->status, [CompanyStatus::Active, CompanyStatus::Trial], true)) {
            $company->update(['status' => CompanyStatus::PastDue]);
        }

        $this->alerts->raise($company->id, AlertType::SubscriptionExpired, 'Subscription expired',
            "Your {$sub->plan?->name} subscription ended on {$sub->ends_on->format('d M Y')}. Please renew within ".self::GRACE_DAYS.' days to keep access.',
            severity: 'critical', data: ['subscription' => $sub->uid]);
        $this->email($company, $sub, -1);
        Audit::log('subscription.expired', $sub, companyId: $company->id);
    }

    private function warn(Subscription $sub, Company $company, int $daysLeft): void
    {
        $when = match (true) {
            $daysLeft <= 0 => 'today',
            $daysLeft === 1 => 'tomorrow',
            default => "in {$daysLeft} days",
        };

        $this->alerts->raise($company->id, AlertType::SubscriptionExpiring, "Subscription ends {$when}",
            "Your {$sub->plan?->name} subscription ends on {$sub->ends_on->format('d M Y')}. Contact us to renew.",
            severity: $daysLeft <= 7 ? 'warning' : 'info', data: ['subscription' => $sub->uid, 'days_left' => $daysLeft]);
        $this->email($company, $sub, $daysLeft);
    }

    /** Email the company admins (and the company contact address). A mail problem never stops the check. */
    private function email(Company $company, Subscription $sub, int $daysLeft): void
    {
        try {
            $admins = User::inCompany($company->id)->where('role', Role::CompanyAdmin->value)->where('is_active', true)->get();
            $notification = new SubscriptionExpiringNotification($company->name, $sub->plan?->name ?? 'TrackPro', $sub->ends_on->format('d M Y'), $daysLeft);

            if ($admins->isNotEmpty()) {
                Notification::send($admins, $notification);
            }
            if ($company->contact_email && ! $admins->contains('email', $company->contact_email)) {
                Notification::route('mail', $company->contact_email)->notify($notification);
            }
        } catch (Throwable $e) {
            Log::warning('Subscription email could not be sent: '.$e->getMessage(), ['company' => $company->id]);
        }
    }

    private function defaultEnd(Carbon $starts, string $cycle): Carbon
    {
        return match ($cycle) {
            'yearly' => $starts->copy()->addYear()->subDay(),
            default => $starts->copy()->addMonth()->subDay(),
        };
    }
}
