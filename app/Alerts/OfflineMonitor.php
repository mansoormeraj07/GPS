<?php

namespace App\Alerts;

use App\Enums\AlertType;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Run every 5 minutes by the scheduler (php artisan trackpro:check-offline).
 *
 *  - A vehicle WITH a GPS device installed whose newest point is older than
 *    trackpro.alerts.offline_minutes gets ONE "offline" alert (per outage).
 *  - When it sends data again, it gets one "back online" alert.
 *  - Vehicles that never sent any data are skipped (nothing to compare with).
 *  - The alert's source follows the last GPS point: a silent DEMO device creates a SIMULATED alert.
 */
class OfflineMonitor
{
    public function __construct(private TenantContext $tenant, private AlertService $alerts) {}

    /** @return array{offline:int, online:int} */
    public function run(?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->utc();
        $minutes = (int) config('trackpro.alerts.offline_minutes', 30);
        $limit = $now->copy()->subMinutes($minutes)->format('Y-m-d H:i:s');
        $result = ['offline' => 0, 'online' => 0];

        $this->tenant->runAsPlatform(function () use ($now, $minutes, $limit, &$result) {
            // 1. Newly offline
            $rows = DB::table('vehicle_latest_positions as l')
                ->join('vehicles as v', 'v.id', '=', 'l.vehicle_id')
                ->join('gps_devices as d', 'd.vehicle_id', '=', 'v.id')   // only vehicles that still have a device
                ->whereNull('v.deleted_at')
                ->where('v.status', '!=', 'inactive')
                ->whereNull('l.offline_alerted_at')
                ->where('l.recorded_at', '<', $limit)
                ->get(['l.vehicle_id', 'l.company_id', 'l.recorded_at', 'l.latitude', 'l.longitude', 'l.source', 'v.registration_no']);

            foreach ($rows as $row) {
                $last = Carbon::parse($row->recorded_at, 'UTC');
                $source = $row->source === 'device' ? 'device' : 'simulated';
                $this->alerts->raise(
                    companyId: (int) $row->company_id,
                    type: AlertType::VehicleOffline,
                    title: "{$row->registration_no} is offline",
                    message: "No GPS data for more than {$minutes} minutes. Last position: ".self::ago($now->getTimestamp() - $last->getTimestamp()).' ago.'
                        .($source === 'simulated' ? ' (Simulated demo device.)' : ''),
                    source: $source,
                    severity: 'warning',
                    vehicleId: (int) $row->vehicle_id,
                    data: ['lat' => (float) $row->latitude, 'lng' => (float) $row->longitude, 'last_seen' => $last->toIso8601String(), 'vehicle' => $row->registration_no],
                    occurredAt: $now,
                );
                DB::table('vehicle_latest_positions')->where('vehicle_id', $row->vehicle_id)->update(['offline_alerted_at' => $now->format('Y-m-d H:i:s')]);
                $result['offline']++;
            }

            // 2. Back online (an offline alert was sent, and a fresh point has arrived since)
            $back = DB::table('vehicle_latest_positions as l')
                ->join('vehicles as v', 'v.id', '=', 'l.vehicle_id')
                ->whereNotNull('l.offline_alerted_at')
                ->where('l.recorded_at', '>=', $limit)
                ->get(['l.vehicle_id', 'l.company_id', 'l.recorded_at', 'l.offline_alerted_at', 'l.source', 'v.registration_no']);

            foreach ($back as $row) {
                $source = $row->source === 'device' ? 'device' : 'simulated';
                $this->alerts->raise(
                    companyId: (int) $row->company_id,
                    type: AlertType::VehicleOnline,
                    title: "{$row->registration_no} is back online",
                    message: 'GPS data is arriving again.'.($source === 'simulated' ? ' (Simulated demo device.)' : ''),
                    source: $source,
                    severity: 'info',
                    vehicleId: (int) $row->vehicle_id,
                    data: ['vehicle' => $row->registration_no],
                    occurredAt: Carbon::parse($row->recorded_at, 'UTC'),
                );
                DB::table('vehicle_latest_positions')->where('vehicle_id', $row->vehicle_id)->update(['offline_alerted_at' => null]);
                $result['online']++;
            }
        });

        return $result;
    }

    /** 95 → "1 min", 5400 → "1 h 30 min", 200000 → "2 days" */
    public static function ago(int $seconds): string
    {
        $m = intdiv(max(0, $seconds), 60);
        if ($m < 60) {
            return "{$m} min";
        }
        if ($m < 48 * 60) {
            return intdiv($m, 60).' h'.($m % 60 ? ' '.($m % 60).' min' : '');
        }

        return intdiv($m, 1440).' days';
    }
}
