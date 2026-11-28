<?php

namespace App\Enums;

/** Kinds of alerts. Stored in alerts.type. */
enum AlertType: string
{
    case GeofenceEnter = 'geofence_enter';
    case GeofenceExit = 'geofence_exit';
    case VehicleOffline = 'vehicle_offline';
    case VehicleOnline = 'vehicle_online';
    case SubscriptionExpiring = 'subscription_expiring';
    case SubscriptionExpired = 'subscription_expired';
    case CompanySuspended = 'company_suspended';

    public function label(): string
    {
        return match ($this) {
            self::GeofenceEnter => 'Geofence entry',
            self::GeofenceExit => 'Geofence exit',
            self::VehicleOffline => 'Vehicle offline',
            self::VehicleOnline => 'Back online',
            self::SubscriptionExpiring => 'Subscription expiring',
            self::SubscriptionExpired => 'Subscription expired',
            self::CompanySuspended => 'Account suspended',
        };
    }

    /** Lucide icon name */
    public function icon(): string
    {
        return match ($this) {
            self::GeofenceEnter => 'log-in',
            self::GeofenceExit => 'log-out',
            self::VehicleOffline => 'wifi-off',
            self::VehicleOnline => 'wifi',
            self::SubscriptionExpiring, self::SubscriptionExpired => 'calendar-clock',
            self::CompanySuspended => 'ban',
        };
    }

    /** Alert types a company user can filter on */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
