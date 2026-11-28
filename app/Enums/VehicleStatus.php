<?php

namespace App\Enums;

/**
 * Live status of a vehicle, from its newest GPS point:
 *   Moving  – speed at or above config('trackpro.tracking.moving_speed_kmh') (default 5 km/h)
 *   Idle    – standing still (engine on = idling, engine off = parked; the popup shows which)
 *   Offline – no GPS point for config('trackpro.tracking.offline_minutes') (default 10 min), or never
 */
enum VehicleStatus: string
{
    case Moving = 'moving';
    case Idle = 'idle';
    case Offline = 'offline';

    /** Pure function (no database) so it is easy to test. */
    public static function evaluate(?int $recordedAtTimestamp, ?float $speedKmh, ?int $now = null, ?int $offlineMinutes = null, ?float $movingSpeed = null): self
    {
        $now ??= time();
        $offlineMinutes ??= (int) config('trackpro.tracking.offline_minutes', 10);
        $movingSpeed ??= (float) config('trackpro.tracking.moving_speed_kmh', 5);

        if ($recordedAtTimestamp === null || ($now - $recordedAtTimestamp) > $offlineMinutes * 60) {
            return self::Offline;
        }

        return ($speedKmh ?? 0) >= $movingSpeed ? self::Moving : self::Idle;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Moving => '#0ca30c',
            self::Idle => '#e09a00',
            self::Offline => '#8f96a3',
        };
    }
}
