<?php

namespace App\Gps;

use Illuminate\Support\Carbon;

/**
 * TrackPro's ONE standard position format.
 * Every decoder (whatever the device brand) produces this object, and the rest
 * of TrackPro only ever works with it. Speeds are km/h, times are UTC.
 */
final class NormalizedPosition
{
    public function __construct(
        public readonly string $imei,
        public readonly Carbon $recordedAt,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly float $speedKmh = 0.0,
        public readonly ?int $heading = null,
        public readonly ?int $altitudeM = null,
        public readonly ?int $satellites = null,
        public readonly ?bool $ignition = null,
        public readonly array $extra = [],
        public readonly string $protocol = 'unknown',
    ) {}

    /** Returns a reason when the values are impossible, or null when they look fine. */
    public function problem(): ?string
    {
        return match (true) {
            $this->latitude < -90 || $this->latitude > 90 => 'invalid_latitude',
            $this->longitude < -180 || $this->longitude > 180 => 'invalid_longitude',
            $this->latitude == 0.0 && $this->longitude == 0.0 => 'no_gps_fix',
            $this->speedKmh < 0 || $this->speedKmh > 400 => 'invalid_speed',
            $this->recordedAt->gt(now()->addMinutes(10)) => 'time_in_future',
            $this->recordedAt->lt(now()->subDays(60)) => 'time_too_old',
            default => null,
        };
    }

    public const KNOTS_TO_KMH = 1.852;
}
