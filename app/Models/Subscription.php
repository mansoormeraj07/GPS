<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A company's subscription to a plan for a period. Company-scoped: a company user
 * only ever sees their own company's subscriptions. Created and changed only by the
 * Super Admin, through App\Billing\SubscriptionService.
 */
class Subscription extends Model
{
    use BelongsToCompany, HasFactory, HasUlids;

    protected $fillable = [
        'plan_id', 'status', 'billing_cycle', 'starts_on', 'ends_on',
        'vehicle_limit', 'user_limit', 'price', 'currency', 'notes', 'last_alert_days', 'cancelled_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'status' => SubscriptionStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'vehicle_limit' => 'integer',
            'user_limit' => 'integer',
            'price' => 'decimal:2',
            'last_alert_days' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    public function uniqueIds(): array
    {
        return ['uid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Whole days left until the end date, in the given time zone.
     * 0 = ends today, negative = already ended.
     */
    public function daysLeft(?string $timezone = null, ?Carbon $today = null): int
    {
        $tz = $timezone ?: 'UTC';
        $today = ($today ?? now($tz))->copy()->setTimezone($tz)->startOfDay();
        $end = Carbon::parse($this->ends_on->toDateString(), $tz)->startOfDay();

        return (int) round($today->diffInDays($end, false));   // round: a daylight-saving day is 23 or 25 hours
    }

    public function isCurrent(): bool
    {
        return $this->status === SubscriptionStatus::Active;
    }
}
