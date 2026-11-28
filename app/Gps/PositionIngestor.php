<?php

namespace App\Gps;

use App\Alerts\GeofenceMonitor;
use App\Models\GpsDevice;
use App\Models\IngestRejection;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * THE one place where GPS positions enter the database – from every route
 * (HTTP devices, Traccar gateway, demo simulator).
 *
 *  1. Finds the device by IMEI (platform-wide lookup).
 *  2. Marks the device as "seen" (this drives the connection status) – even if the
 *     position is refused, so a new device in stock can be tested before it is lent.
 *  3. Refuses impossible values, unknown IMEIs and devices that are not lent to a company.
 *  4. Stores the position with company_id / vehicle_id FROZEN from the device's
 *     current assignment (never from the message).
 */
class PositionIngestor
{
    public const STORED = 'stored';
    public const DUPLICATE = 'duplicate';
    public const UNKNOWN_DEVICE = 'unknown_device';
    public const NOT_ASSIGNED = 'device_not_assigned';
    public const DEVICE_MISMATCH = 'device_mismatch';

    public function __construct(private TenantContext $tenant, private GeofenceMonitor $geofences) {}

    /**
     * @param  NormalizedPosition[]  $positions
     * @param  GpsDevice|null  $authenticatedDevice  When the request was signed with a DEVICE token,
     *                                             every position must belong to that device.
     * @return array{stored:int, duplicate:int, rejected:int, reasons:array<string,int>}
     */
    public function ingestMany(array $positions, string $source, ?GpsDevice $authenticatedDevice = null, ?string $ip = null): array
    {
        $summary = ['stored' => 0, 'duplicate' => 0, 'rejected' => 0, 'reasons' => []];

        foreach ($positions as $position) {
            $outcome = $this->ingest($position, $source, $authenticatedDevice, $ip);

            if ($outcome === self::STORED) {
                $summary['stored']++;
            } elseif ($outcome === self::DUPLICATE) {
                $summary['duplicate']++;
            } else {
                $summary['rejected']++;
                $summary['reasons'][$outcome] = ($summary['reasons'][$outcome] ?? 0) + 1;
            }
        }

        return $summary;
    }

    public function ingest(NormalizedPosition $position, string $source, ?GpsDevice $authenticatedDevice = null, ?string $ip = null): string
    {
        return $this->tenant->runAsPlatform(function () use ($position, $source, $authenticatedDevice, $ip) {
            if ($authenticatedDevice && $authenticatedDevice->imei !== $position->imei) {
                return $this->reject($position, self::DEVICE_MISMATCH, $ip);
            }

            $device = $authenticatedDevice ?? GpsDevice::where('imei', $position->imei)->first();
            if (! $device) {
                return $this->reject($position, self::UNKNOWN_DEVICE, $ip);
            }

            // The device is alive, whatever happens next
            GpsDevice::whereKey($device->id)->update(['last_seen_at' => now()]);

            if ($problem = $position->problem()) {
                return $this->reject($position, $problem, $ip);
            }

            if ($device->company_id === null) {
                return $this->reject($position, self::NOT_ASSIGNED, $ip);
            }

            $row = [
                'company_id' => $device->company_id,     // frozen: whoever has the device NOW
                'gps_device_id' => $device->id,
                'vehicle_id' => $device->vehicle_id,      // NULL if lent but not installed yet
                'recorded_at' => $position->recordedAt->copy()->utc()->format('Y-m-d H:i:s'),
                'received_at' => now()->utc()->format('Y-m-d H:i:s'),
                'latitude' => round($position->latitude, 7),
                'longitude' => round($position->longitude, 7),
                'speed_kmh' => round($position->speedKmh, 2),
                'heading' => $position->heading !== null ? (($position->heading % 360) + 360) % 360 : null,
                'altitude_m' => $position->altitudeM,
                'satellites' => $position->satellites,
                'ignition' => $position->ignition,
                'source' => $source,
                'extra' => $position->extra ? json_encode($position->extra) : null,
            ];

            $inserted = DB::table('gps_positions')->insertOrIgnore($row);

            if ($inserted > 0 && $device->vehicle_id !== null && $this->updateLatest($row)) {
                // Phase 6: entry / exit alerts – only for the vehicle's NEWEST point
                $this->geofences->check($row, $this->vehicleLabel($device->vehicle_id));
            }

            return $inserted > 0 ? self::STORED : self::DUPLICATE;
        });
    }

    /**
     * Keeps vehicle_latest_positions up to date (used by the live map).
     * Only a NEWER point replaces the stored one – late, buffered points do not move the marker back.
     *
     * @return bool true when this point is now the vehicle's newest point
     */
    private function updateLatest(array $row): bool
    {
        $current = DB::table('vehicle_latest_positions')->where('vehicle_id', $row['vehicle_id'])->value('recorded_at');

        // Both are 'Y-m-d H:i:s' UTC text, so text comparison = time comparison
        if ($current !== null && strcmp((string) $current, $row['recorded_at']) >= 0) {
            return false;
        }

        DB::table('vehicle_latest_positions')->updateOrInsert(
            ['vehicle_id' => $row['vehicle_id']],
            [
                'company_id' => $row['company_id'],
                'gps_device_id' => $row['gps_device_id'],
                'recorded_at' => $row['recorded_at'],
                'received_at' => $row['received_at'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'speed_kmh' => $row['speed_kmh'],
                'heading' => $row['heading'],
                'ignition' => $row['ignition'],
                'satellites' => $row['satellites'],
                'source' => $row['source'],
            ]
        );

        return true;
    }

    /** Registration number for alert texts (cached per run). */
    private array $labels = [];

    private function vehicleLabel(int $vehicleId): string
    {
        return $this->labels[$vehicleId] ??= (string) (DB::table('vehicles')->where('id', $vehicleId)->value('registration_no') ?? 'Vehicle');
    }

    private function reject(NormalizedPosition $position, string $reason, ?string $ip): string
    {
        IngestRejection::create([
            'imei' => mb_substr($position->imei, 0, 20),
            'protocol' => $position->protocol,
            'reason' => $reason,
            'payload' => [
                'recorded_at' => $position->recordedAt->toIso8601String(),
                'latitude' => $position->latitude,
                'longitude' => $position->longitude,
                'speed_kmh' => $position->speedKmh,
            ],
            'ip_address' => $ip,
            'received_at' => now(),
        ]);

        return $reason;
    }
}
