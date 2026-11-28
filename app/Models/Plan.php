<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A subscription plan on the price list. Platform-wide (not company data); only the Super Admin edits plans. */
class Plan extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'code', 'name', 'description', 'price_monthly', 'price_yearly', 'currency',
        'max_vehicles', 'max_users', 'history_days', 'is_trial', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'max_vehicles' => 'integer',
            'max_users' => 'integer',
            'history_days' => 'integer',
            'is_trial' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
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

    /** Subscriptions of ALL companies (Super Admin use only). */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->withoutGlobalScopes();
    }

    public function priceFor(string $cycle): float
    {
        return (float) ($cycle === 'yearly' ? ($this->price_yearly ?? $this->price_monthly * 12) : $this->price_monthly);
    }
}
