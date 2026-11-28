<?php

namespace App\Enums;

/** Status of one subscription row. Stored in subscriptions.status. */
enum SubscriptionStatus: string
{
    case Active = 'active';         // valid now (or starting later)
    case Expired = 'expired';       // end date passed without renewal
    case Cancelled = 'cancelled';   // stopped by the Super Admin
    case Replaced = 'replaced';     // a newer subscription took over (plan change)

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
            self::Replaced => 'Replaced',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-green-50 text-green-700 ring-green-600/20',
            self::Expired => 'bg-red-50 text-red-700 ring-red-600/20',
            self::Cancelled => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            self::Replaced => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
