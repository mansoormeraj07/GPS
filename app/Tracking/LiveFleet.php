<?php

namespace App\Tracking;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the data for the live map: one row per vehicle with its newest position,
 * Moving / Idle / Offline status, and whether that data is SIMULATED or from a real device.
 *
 * The vehicle query that comes in is already limited to the user's company
 * (company users) or to the chosen company (Super Admin).
 */
class LiveFleet
{
    /** @return array{vehicles: array, counts: array} */
    public function build(Builder $vehicles, bool $withCompany = false, int $limit = 2000): array
    {
        $rows = $vehicles
            ->with(array_filter([
                'latestPosition',
                'currentDriver:id,name,phone',
                'gpsDevice:id,vehicle_id,imei,last_seen_at,is_simulated',
                $withCompany ? 'company:id,uid,name' : null,
            ]))
            ->orderBy('registration_no')
            ->limit($limit)
            ->get()
            ->map(fn (Vehicle $v) => $this->row($v, $withCompany))
            ->all();

        $counts = ['total' => count($rows), 'moving' => 0, 'idle' => 0, 'offline' => 0, 'simulated' => 0, 'real' => 0];
        foreach ($rows as $row) {
            $counts[$row['status']]++;
            if ($row['source'] === 'simulated') {
                $counts['simulated']++;
            } elseif ($row['source'] === 'device') {
                $counts['real']++;
            }
        }

        return ['vehicles' => $rows, 'counts' => $counts];
    }

    public function row(Vehicle $v, bool $withCompany = false): array
    {
        $p = $v->latestPosition;
        $timestamp = $p?->recorded_at?->getTimestamp();
        $status = VehicleStatus::evaluate($timestamp, $p?->speed_kmh);

        return [
            'id' => $v->uid,
            'registration_no' => $v->registration_no,
            'name' => $v->name,
            'type' => $v->type,
            'driver' => $v->currentDriver?->name,
            'company' => $withCompany ? $v->company?->name : null,
            'lat' => $p?->latitude,
            'lng' => $p?->longitude,
            'speed_kmh' => $p ? round($p->speed_kmh) : null,
            'heading' => $p?->heading,
            'ignition' => $p?->ignition,
            'satellites' => $p?->satellites,
            'status' => $status->value,
            'recorded_at' => $p?->recorded_at?->toIso8601String(),
            'recorded_ts' => $timestamp,
            // Where the data came from. 'simulated' is ALWAYS shown as simulated in the interface.
            'source' => $p?->source,
            'device_imei' => $v->gpsDevice?->imei,
            'has_device' => $v->gpsDevice !== null,
        ];
    }
}
