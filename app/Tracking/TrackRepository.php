<?php

namespace App\Tracking;

use App\Models\GpsPosition;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

/** Reads a vehicle's GPS points for a time window (company filter applies automatically). */
class TrackRepository
{
    public const MAX_POINTS = 20000;

    /**
     * @return array<int, array{t:int, lat:float, lng:float, speed:float, heading:?int, ignition:?bool, source:string}>
     */
    public function points(Vehicle $vehicle, Carbon $from, Carbon $to): array
    {
        return GpsPosition::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereBetween('recorded_at', [$from->copy()->utc()->format('Y-m-d H:i:s'), $to->copy()->utc()->format('Y-m-d H:i:s')])
            ->orderBy('recorded_at')
            ->limit(self::MAX_POINTS)
            ->toBase()
            ->get(['recorded_at', 'latitude', 'longitude', 'speed_kmh', 'heading', 'ignition', 'source'])
            ->map(fn ($r) => [
                't' => Carbon::parse($r->recorded_at, 'UTC')->getTimestamp(),
                'lat' => (float) $r->latitude,
                'lng' => (float) $r->longitude,
                'speed' => (float) $r->speed_kmh,
                'heading' => $r->heading !== null ? (int) $r->heading : null,
                'ignition' => $r->ignition === null ? null : (bool) $r->ignition,
                'source' => (string) $r->source,
            ])
            ->all();
    }
}
