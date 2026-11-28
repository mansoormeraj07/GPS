<?php

namespace App\Enums;

/** Where a GPS device is in its life cycle. Stored in gps_devices.status. */
enum DeviceStatus: string
{
    case InStock = 'in_stock';     // owned by the platform, not lent
    case Assigned = 'assigned';    // lent to a company, not in a vehicle yet
    case Installed = 'installed';  // fitted in a vehicle
    case Faulty = 'faulty';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::Assigned => 'Lent to company',
            self::Installed => 'Installed',
            self::Faulty => 'Faulty',
            self::Retired => 'Retired',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::InStock => 'bg-slate-100 text-slate-700 ring-slate-500/20',
            self::Assigned => 'bg-brand-50 text-brand-700 ring-brand-600/20',
            self::Installed => 'bg-green-50 text-green-700 ring-green-600/20',
            self::Faulty => 'bg-red-50 text-red-700 ring-red-600/20',
            self::Retired => 'bg-slate-100 text-slate-500 ring-slate-400/20',
        };
    }
}
