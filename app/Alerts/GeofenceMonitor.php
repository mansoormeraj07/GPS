<?php

namespace App\Alerts;

use App\Enums\AlertType;
use App\Models\Geofence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Called by PositionIngestor for every NEW GPS point of a vehicle.
 * Compares "inside / outside" for each active geofence of the vehicle's company with the
 * stored state, and raises an entry or exit alert when it changes.
 *
 *  - The first point ever seen for a vehicle/geofence pair only records the state (no alert).
 *  - Points older than the last checked point are ignored (late, buffered data cannot
 *    produce entry/exit alerts in the wrong order).
 *  - The alert's source is the point's source: simulated points create SIMULATED alerts.
 */
class GeofenceMonitor
{
    /** Geofences per company, kept for a short time (the simulator sends many points in one run). */
    private array $cache = [];

    private const CACHE_SECONDS = 30;

    public function __construct(private AlertService $alerts) {}

    /**
     * @param  array  $row  the stored gps_positions row (company_id, vehicle_id, recorded_at 'Y-m-d H:i:s' UTC, latitude, longitude, speed_kmh, source)
     * @return int number of alerts raised
     */
    public function check(array $row, ?string $vehicleLabel = null): int
    {
        $geofences = $this->geofencesFor((int) $row['company_id']);
        if (! $geofences) {
            return 0;
        }

        $vehicleId = (int) $row['vehicle_id'];
        $lat = (float) $row['latitude'];
        $lng = (float) $row['longitude'];
        $time = (string) $row['recorded_at'];

        $states = DB::table('geofence_vehicle_states')
            ->where('vehicle_id', $vehicleId)
            ->whereIn('geofence_id', array_keys($geofences))
            ->get()
            ->keyBy('geofence_id');

        $raised = 0;
        foreach ($geofences as $id => $geofence) {
            $inside = $geofence->contains($lat, $lng);
            $state = $states->get($id);

            if (! $state) {
                DB::table('geofence_vehicle_states')->insertOrIgnore([
                    'geofence_id' => $id, 'vehicle_id' => $vehicleId, 'company_id' => $row['company_id'],
                    'inside' => $inside, 'changed_at' => $time, 'checked_at' => $time,
                ]);

                continue;
            }

            // Late point (older than what we already checked): ignore
            if (strcmp($time, (string) $state->checked_at) <= 0) {
                continue;
            }

            if ((bool) $state->inside === $inside) {
                DB::table('geofence_vehicle_states')->where('geofence_id', $id)->where('vehicle_id', $vehicleId)
                    ->update(['checked_at' => $time]);

                continue;
            }

            DB::table('geofence_vehicle_states')->where('geofence_id', $id)->where('vehicle_id', $vehicleId)
                ->update(['inside' => $inside, 'changed_at' => $time, 'checked_at' => $time]);

            if (($inside && $geofence->alert_on_enter) || (! $inside && $geofence->alert_on_exit)) {
                $this->raise($geofence, $row, $inside, $vehicleLabel);
                $raised++;
            }
        }

        return $raised;
    }

    /** Forget cached geofences (after a geofence is saved or deleted, and in tests). */
    public function flush(): void
    {
        $this->cache = [];
    }

    /** @return array<int, Geofence> */
    private function geofencesFor(int $companyId): array
    {
        $cached = $this->cache[$companyId] ?? null;
        if ($cached && $cached['at'] > time() - self::CACHE_SECONDS) {
            return $cached['list'];
        }

        $list = Geofence::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->get()
            ->keyBy('id')
            ->all();

        $this->cache[$companyId] = ['at' => time(), 'list' => $list];

        return $list;
    }

    private function raise(Geofence $geofence, array $row, bool $entered, ?string $vehicleLabel): void
    {
        $vehicle = $vehicleLabel ?: 'Vehicle';
        $verb = $entered ? 'entered' : 'left';
        $source = $row['source'] === 'device' ? 'device' : 'simulated';

        $this->alerts->raise(
            companyId: (int) $row['company_id'],
            type: $entered ? AlertType::GeofenceEnter : AlertType::GeofenceExit,
            title: "{$vehicle} {$verb} {$geofence->name}",
            message: 'Speed '.round((float) $row['speed_kmh']).' km/h.'.($source === 'simulated' ? ' (Simulated demo data.)' : ''),
            source: $source,
            severity: 'info',
            vehicleId: (int) $row['vehicle_id'],
            geofenceId: $geofence->id,
            data: [
                'lat' => (float) $row['latitude'], 'lng' => (float) $row['longitude'],
                'speed_kmh' => (float) $row['speed_kmh'], 'geofence' => $geofence->name, 'vehicle' => $vehicle,
            ],
            occurredAt: Carbon::parse($row['recorded_at'], 'UTC'),
        );
    }
}
