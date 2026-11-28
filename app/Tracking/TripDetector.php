<?php

namespace App\Tracking;

/**
 * Turns a list of GPS points into TRIPS. Plain PHP (no database), so it is easy to test.
 *
 * A point is an array: ['t' => unix seconds, 'lat' => float, 'lng' => float,
 *                       'speed' => km/h, 'ignition' => bool|null, 'source' => 'device'|'simulated']
 * Points must be sorted by time (oldest first).
 *
 * Rules (all in config/trackpro.php → tracking):
 *  - A trip STARTS at the first point at or above moving_speed_kmh.
 *  - A trip ENDS at its last moving point when the vehicle then stands still for
 *    stop_minutes, when the ignition is switched off, or when data stops for
 *    longer than max_gap_minutes.
 *  - Short stops inside a trip (traffic lights) count as idle time.
 *  - Trips shorter than min_trip_km are ignored (GPS drift while parked).
 */
class TripDetector
{
    public function __construct(
        private float $movingSpeedKmh = 5,
        private int $stopMinutes = 5,
        private float $minTripKm = 0.2,
        private int $maxGapMinutes = 30,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            (float) config('trackpro.tracking.moving_speed_kmh', 5),
            (int) config('trackpro.tracking.stop_minutes', 5),
            (float) config('trackpro.tracking.min_trip_km', 0.2),
            (int) config('trackpro.tracking.max_gap_minutes', 30),
        );
    }

    /**
     * @param  array<int, array>  $points
     * @param  int|null  $now  Used to mark the last trip as "in progress"
     * @return array<int, array> trips, oldest first
     */
    public function detect(array $points, ?int $now = null): array
    {
        $now ??= time();
        $trips = [];
        $trip = null;
        $prev = null;

        foreach ($points as $p) {
            $moving = (float) $p['speed'] >= $this->movingSpeedKmh;

            if ($trip !== null && $prev !== null && ($p['t'] - $prev['t']) > $this->maxGapMinutes * 60) {
                // Data gap: close the trip at its last moving point
                $trips[] = $this->finish($trip);
                $trip = null;
            }

            if ($trip === null) {
                if ($moving && $p['ignition'] !== false) {
                    // Start from the previous (standing) point if it is close in time: that is where the vehicle set off
                    $start = ($prev !== null && ($p['t'] - $prev['t']) <= 120) ? $prev : $p;
                    $trip = $this->start($start);
                    if ($start !== $p) {
                        $this->addMovingPoint($trip, $start, $p);
                    }
                }
                $prev = $p;

                continue;
            }

            if ($moving && $p['ignition'] !== false) {
                // Moving again: the standing time since the last moving point was idle time
                $trip['idle_s'] += $trip['pending_idle_s'];
                $trip['distance_km'] += $trip['pending_km'];
                $trip['pending_idle_s'] = 0;
                $trip['pending_km'] = 0.0;
                $this->addMovingPoint($trip, $prev, $p);
            } else {
                $trip['pending_idle_s'] += $p['t'] - $prev['t'];
                $trip['pending_km'] += $this->distanceKm($prev, $p);
                $trip['sources'][$p['source'] ?? 'device'] = true;

                $stoppedFor = $p['t'] - $trip['last_move']['t'];
                if ($p['ignition'] === false || $stoppedFor >= $this->stopMinutes * 60) {
                    $trips[] = $this->finish($trip);
                    $trip = null;
                }
            }

            $prev = $p;
        }

        if ($trip !== null) {
            $finished = $this->finish($trip);
            // Still going if the last point is recent and there was no long stop
            $finished['in_progress'] = ($now - $trip['last_point']['t']) < $this->stopMinutes * 60 && $trip['pending_idle_s'] < $this->stopMinutes * 60;
            $trips[] = $finished;
        }

        return array_values(array_filter($trips, fn ($t) => $t['distance_km'] >= $this->minTripKm));
    }

    private function start(array $p): array
    {
        return [
            'start' => $p,
            'last_move' => $p,
            'last_point' => $p,
            'distance_km' => 0.0,
            'idle_s' => 0,
            'pending_idle_s' => 0,
            'pending_km' => 0.0,
            'max_speed' => (float) $p['speed'],
            'points' => 1,
            'sources' => [($p['source'] ?? 'device') => true],
        ];
    }

    private function addMovingPoint(array &$trip, array $from, array $to): void
    {
        $trip['distance_km'] += $this->distanceKm($from, $to);
        $trip['max_speed'] = max($trip['max_speed'], (float) $to['speed']);
        $trip['last_move'] = $to;
        $trip['last_point'] = $to;
        $trip['points']++;
        $trip['sources'][$to['source'] ?? 'device'] = true;
    }

    private function finish(array $trip): array
    {
        $start = $trip['start'];
        $end = $trip['last_move'];
        $duration = max(0, $end['t'] - $start['t']);
        $sources = array_keys($trip['sources']);

        return [
            'start_t' => $start['t'],
            'end_t' => $end['t'],
            'start_lat' => $start['lat'],
            'start_lng' => $start['lng'],
            'end_lat' => $end['lat'],
            'end_lng' => $end['lng'],
            'distance_km' => round($trip['distance_km'], 2),
            'duration_s' => $duration,
            'idle_s' => min($trip['idle_s'], $duration),
            'max_speed_kmh' => round($trip['max_speed'], 1),
            'avg_speed_kmh' => $duration > 0 ? round($trip['distance_km'] / ($duration / 3600), 1) : 0.0,
            'points' => $trip['points'],
            // 'simulated' only if every point was simulated; 'mixed' must never be shown as real
            'source' => count($sources) === 1 ? $sources[0] : 'mixed',
            'in_progress' => false,
        ];
    }

    /** Great-circle distance between two points (haversine formula). */
    public function distanceKm(array $a, array $b): float
    {
        $r = 6371.0;
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($h)));
    }
}
