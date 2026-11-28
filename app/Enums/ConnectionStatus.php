<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

/**
 * Device connection status, worked out from gps_devices.last_seen_at
 * (the last time ANY message from the device reached TrackPro).
 * Thresholds are set in config/trackpro.php → connection.
 */
enum ConnectionStatus: string
{
    case Online = 'online';
    case Delayed = 'delayed';
    case Offline = 'offline';
    case Never = 'never';

    public static function fromLastSeen(?Carbon $lastSeen): self
    {
        if ($lastSeen === null) {
            return self::Never;
        }

        $minutes = $lastSeen->diffInMinutes(now(), absolute: true);

        return match (true) {
            $minutes <= config('trackpro.connection.online_minutes', 5) => self::Online,
            $minutes <= config('trackpro.connection.offline_minutes', 60) => self::Delayed,
            default => self::Offline,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Delayed => 'Delayed',
            self::Offline => 'Offline',
            self::Never => 'Never connected',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Online => 'Sent data in the last '.config('trackpro.connection.online_minutes', 5).' minutes',
            self::Delayed => 'No data for a while (up to '.config('trackpro.connection.offline_minutes', 60).' minutes)',
            self::Offline => 'No data for more than '.config('trackpro.connection.offline_minutes', 60).' minutes',
            self::Never => 'Has not sent any data yet',
        };
    }

    /** [badge classes, dot colour classes] */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Online => 'bg-green-50 text-green-700 ring-green-600/20',
            self::Delayed => 'bg-amber-50 text-amber-800 ring-amber-600/25',
            self::Offline => 'bg-red-50 text-red-700 ring-red-600/20',
            self::Never => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::Online => 'bg-green-500',
            self::Delayed => 'bg-amber-500',
            self::Offline => 'bg-red-500',
            self::Never => 'bg-slate-400',
        };
    }
}
