<?php

namespace App\Enums;

/**
 * Account status of a client company. Stored in companies.status.
 */
enum CompanyStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Trial',
            self::Active => 'Active',
            self::PastDue => 'Past due',
            self::Suspended => 'Suspended',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Can users of a company with this status log in and use the app? */
    public function allowsAccess(): bool
    {
        return in_array($this, [self::Trial, self::Active, self::PastDue], true);
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Trial => 'bg-brand-50 text-brand-700 ring-brand-600/20',
            self::Active => 'bg-green-50 text-green-700 ring-green-600/20',
            self::PastDue => 'bg-amber-50 text-amber-800 ring-amber-600/25',
            self::Suspended => 'bg-red-50 text-red-700 ring-red-600/20',
            self::Cancelled => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
