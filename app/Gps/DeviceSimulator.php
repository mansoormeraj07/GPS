<?php

namespace App\Gps;

use App\Enums\DeviceStatus;
use App\Models\GpsDevice;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * DEMO ONLY – makes simulated devices (is_simulated = true) "drive" around Dubai.
 * Every position goes through the SAME PositionIngestor as real devices, always with
 * source = 'simulated', so simulated data can never be mistaken for real GPS data.
 *
 * Each demo vehicle follows a 40-minute cycle: about 28 minutes driving (with short
 * stops at traffic lights), 6 minutes idling (engine on, standing still), then about
 * 6 minutes parked with the engine off. That produces realistic trips for Trip History
 * and Route Playback, and idle periods for the Idle report (Phase 6: idling was 2 minutes).
 *
 * About 1 in 6 demo devices is kept silent, so the Offline status can be seen.
 */
class DeviceSimulator
{
    private const AREA = ['min_lat' => 24.95, 'max_lat' => 25.35, 'min_lng' => 55.05, 'max_lng' => 55.55];

    private const CYCLE_MINUTES = 40;

    private const DRIVE_MINUTES = 28;

    private const IDLE_MINUTES = 6;

    public function __construct(private PositionIngestor $ingestor, private TenantContext $tenant) {}

    /** Live: one new position (now) for every installed demo device. */
    public function tick(int $secondsSinceLast = 60): array
    {
        return $this->tenant->runAsPlatform(function () use ($secondsSinceLast) {
            $result = ['sent' => 0, 'silent' => 0];

            foreach ($this->demoDevices() as $device) {
                if ($this->staysSilent($device)) {
                    $result['silent']++;

                    continue;
                }

                $state = $this->lastState($device);
                $now = Carbon::now('UTC')->startOfSecond();
                if ($state && $state['t'] >= $now->timestamp) {
                    $now = Carbon::createFromTimestampUTC($state['t'] + 1);
                }

                $this->ingestor->ingest($this->step($device, $state, $now, $secondsSinceLast), 'simulated', $device);
                $result['sent']++;
            }

            return $result;
        });
    }

    /**
     * History: positions every $stepSeconds for the last $hours, so Trip History and
     * Route Playback have something to show right after installing.
     * Silent demo devices get history that stops 90 minutes ago (they show as Offline).
     */
    public function backfill(int $hours = 3, int $stepSeconds = 60): array
    {
        return $this->tenant->runAsPlatform(function () use ($hours, $stepSeconds) {
            $result = ['devices' => 0, 'positions' => 0];
            $end = Carbon::now('UTC')->startOfMinute();

            foreach ($this->demoDevices() as $device) {
                $stop = $this->staysSilent($device) ? $end->copy()->subMinutes(90) : $end;
                $state = null;

                for ($t = $end->copy()->subHours($hours); $t->lte($stop); $t->addSeconds($stepSeconds)) {
                    $position = $this->step($device, $state, $t->copy(), $stepSeconds);
                    $this->ingestor->ingest($position, 'simulated', $device);
                    $state = ['t' => $t->timestamp, 'lat' => $position->latitude, 'lng' => $position->longitude, 'heading' => $position->heading, 'speed' => $position->speedKmh];
                    $result['positions']++;
                }
                // "Last seen" = time of the last simulated point (not the moment the backfill ran)
                GpsDevice::whereKey($device->id)->update(['last_seen_at' => $stop]);
                $result['devices']++;
            }

            return $result;
        });
    }

    public function staysSilent(GpsDevice $device): bool
    {
        return crc32($device->imei) % 6 === 0;
    }

    private function demoDevices(): Collection
    {
        return GpsDevice::query()
            ->where('is_simulated', true)
            ->where('status', DeviceStatus::Installed->value)
            ->whereNotNull('vehicle_id')
            ->get();
    }

    private function lastState(GpsDevice $device): ?array
    {
        $last = DB::table('gps_positions')
            ->where('gps_device_id', $device->id)
            ->orderByDesc('recorded_at')
            ->first(['latitude', 'longitude', 'heading', 'speed_kmh', 'recorded_at']);

        return $last ? [
            't' => Carbon::parse($last->recorded_at, 'UTC')->timestamp,
            'lat' => (float) $last->latitude,
            'lng' => (float) $last->longitude,
            'heading' => $last->heading !== null ? (int) $last->heading : null,
            'speed' => (float) $last->speed_kmh,
        ] : null;
    }

    /** Where is the demo vehicle at time $t, given where it was ($state) $seconds earlier? */
    private function step(GpsDevice $device, ?array $state, Carbon $t, int $seconds): NormalizedPosition
    {
        $seed = crc32($device->imei);
        $lat = $state['lat'] ?? 25.05 + ($seed % 2500) / 10000;
        $lng = $state['lng'] ?? 55.15 + (intdiv($seed, 7) % 3000) / 10000;
        $heading = $state['heading'] ?? $seed % 360;
        $speed = $state['speed'] ?? 40.0;

        $minuteInCycle = (intdiv($t->timestamp, 60) + $seed % self::CYCLE_MINUTES) % self::CYCLE_MINUTES;
        $driving = $minuteInCycle < self::DRIVE_MINUTES;
        $ignition = $minuteInCycle < self::DRIVE_MINUTES + self::IDLE_MINUTES;   // idling before the engine is switched off

        if ($driving && mt_rand(1, 100) > 12) {
            $speed = max(20, min(110, ($speed ?: 35) + mt_rand(-12, 12)));
            $heading = ($heading + mt_rand(-25, 25) + 360) % 360;

            $km = $speed * $seconds / 3600;
            $rad = deg2rad($heading);
            $lat += ($km / 111) * cos($rad);
            $lng += ($km / (111 * cos(deg2rad($lat)))) * sin($rad);

            if ($lat < self::AREA['min_lat'] || $lat > self::AREA['max_lat'] || $lng < self::AREA['min_lng'] || $lng > self::AREA['max_lng']) {
                $heading = ($heading + 180) % 360;
                $lat = min(max($lat, self::AREA['min_lat']), self::AREA['max_lat']);
                $lng = min(max($lng, self::AREA['min_lng']), self::AREA['max_lng']);
            }
        } else {
            $speed = 0.0;   // traffic light, idling or parked
        }

        return new NormalizedPosition(
            imei: $device->imei,
            recordedAt: $t,
            latitude: $lat,
            longitude: $lng,
            speedKmh: (float) $speed,
            heading: (int) $heading,
            satellites: mt_rand(7, 13),
            ignition: $ignition,
            extra: ['battery' => mt_rand(70, 100)],
            protocol: 'simulator',
        );
    }
}
