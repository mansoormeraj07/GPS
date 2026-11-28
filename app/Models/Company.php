<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A client company (tenant). Only the Super Admin manages companies.
 * Not company-scoped itself: it IS the company.
 */
class Company extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'name', 'slug', 'status', 'timezone', 'country',
        'contact_name', 'contact_email', 'contact_phone',
        'max_vehicles', 'max_users',
    ];

    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
            'max_vehicles' => 'integer',
            'max_users' => 'integer',
        ];
    }

    /** The random public ID (uid) is generated automatically; the internal id stays a number. */
    public function uniqueIds(): array
    {
        return ['uid'];
    }

    /** Web addresses and the API use uid, never the internal number. */
    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** All vehicles of this company. Skips the automatic company filter on purpose (Super Admin use). */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class)->withoutGlobalScope(CompanyScope::class);
    }

    /** All subscriptions of this company (Phase 6). */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** Active subscriptions (normally 0 or 1). Use for whereHas() filters. */
    public function activeSubscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->where('status', 'active');
    }

    /** The subscription that is valid now (status active). At most one, see App\Billing\SubscriptionService. */
    public function currentSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->orderByDesc('ends_on')->orderByDesc('id');
    }

    public function allowsAccess(): bool
    {
        return $this->status->allowsAccess();
    }
}
