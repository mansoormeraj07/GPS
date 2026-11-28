<?php

namespace App\Reports;

use App\Tracking\Geo;
use App\Tracking\TripDetector;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Analyses ONE vehicle's GPS points for a period (plain PHP, no database), producing:
 *   - per-day totals (in the company's time zone)
 *   - overspeed events (speed above the vehicle's limit)
 *   - idle events (engine on, standing still for at least idleMinMinutes)
 *   - trips (TripDetector)
 *
 * A point: ['t' => unix, 'lat', 'lng', 'speed' => km/h, 'ignition' => ?bool, 'source' => 'device'|'simulated']
 */
class DayAnalyzer
{
    public function __construct(
        private TripDetector $trips,
        private float $movingSpeedKmh = 5,
        private int $idleMinMinutes = 5,
        private int $maxGapMinutes = 30,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            TripDetector::fromConfig(),
            (float) config('trackpro.tracking.moving_speed_kmh', 5),
            (int) config('trackpro.reports.idle_min_minutes', 5),
            (int) config('trackpro.tracking.max_gap_minutes', 30),
        );
    }

    /**
     * @return array{days: array<string, array>, overspeed: array, idle: array, trips: array}
     */
    public function analyze(array $points, float $speedLimitKmh, string $timezone, ?int $now = null): array
    {
        $tz = new DateTimeZone($timezone);
        $trips = $this->trips->detect($points, $now);
        $overspeed = $this->overspeedEvents($points, $speedLimitKmh);
        $idle = $this->idleEvents($points);

        $days = [];
        $day = function (int $t) use ($tz): string {
            return (new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('Y-m-d');
        };
        $blank = fn () => [
            'distance_km' => 0.0, 'driving_s' => 0, 'idle_s' => 0, 'trips' => 0, 'max_speed_kmh' => 0.0,
            'overspeed_count' => 0, 'overspeed_s' => 0, 'first_move_t' => null, 'last_move_t' => null,
            'points' => 0, 'sources' => [],
        ];

        foreach ($points as $p) {
            $d = $day($p['t']);
            $days[$d] ??= $blank();
            $days[$d]['points']++;
            $days[$d]['max_speed_kmh'] = max($days[$d]['max_speed_kmh'], (float) $p['speed']);
            $days[$d]['sources'][$p['source'] ?? 'device'] = true;
        }

        foreach ($trips as $trip) {   // a trip counts for the day it started
            $d = $day($trip['start_t']);
            $days[$d] ??= $blank();
            $days[$d]['distance_km'] += $trip['distance_km'];
            $days[$d]['driving_s'] += max(0, $trip['duration_s'] - $trip['idle_s']);
            $days[$d]['trips']++;
            $days[$d]['first_move_t'] = min($days[$d]['first_move_t'] ?? PHP_INT_MAX, $trip['start_t']);
            $days[$d]['last_move_t'] = max($days[$d]['last_move_t'] ?? 0, $trip['end_t']);
        }

        foreach ($idle as $event) {
            $d = $day($event['start_t']);
            $days[$d] ??= $blank();
            $days[$d]['idle_s'] += $event['duration_s'];
        }

        foreach ($overspeed as $event) {
            $d = $day($event['start_t']);
            $days[$d] ??= $blank();
            $days[$d]['overspeed_count']++;
            $days[$d]['overspeed_s'] += $event['duration_s'];
        }

        foreach ($days as &$row) {
            $row['distance_km'] = round($row['distance_km'], 2);
            $row['avg_speed_kmh'] = $row['driving_s'] > 0 ? round($row['distance_km'] / ($row['driving_s'] / 3600), 1) : 0.0;
            $row['source'] = self::source(array_keys($row['sources']));
            unset($row['sources']);
        }
        unset($row);
        ksort($days);

        return ['days' => $days, 'overspeed' => $overspeed, 'idle' => $idle, 'trips' => $trips];
    }

    /** Runs of consecutive points above the limit. */
    public function overspeedEvents(array $points, float $limit): array
    {
        $events = [];
        $current = null;
        $prev = null;

        foreach ($points as $p) {
            $over = (float) $p['speed'] > $limit;
            $gap = $prev && ($p['t'] - $prev['t']) > 300;

            if ($current && (! $over || $gap)) {
                $current['end_t'] = $gap ? $prev['t'] : $p['t'];
                $events[] = $this->closeEvent($current);
                $current = null;
            }
            if ($over) {
                if (! $current) {
                    $current = ['start_t' => $p['t'], 'end_t' => $p['t'], 'max_speed_kmh' => (float) $p['speed'], 'limit_kmh' => $limit,
                        'lat' => $p['lat'], 'lng' => $p['lng'], 'sources' => []];
                }
                $current['max_speed_kmh'] = max($current['max_speed_kmh'], (float) $p['speed']);
                $current['end_t'] = $p['t'];
                $current['sources'][$p['source'] ?? 'device'] = true;
            }
            $prev = $p;
        }
        if ($current) {
            $events[] = $this->closeEvent($current);
        }

        return $events;
    }

    /** Runs of standing still with the engine ON, at least idleMinMinutes long. */
    public function idleEvents(array $points): array
    {
        $events = [];
        $current = null;
        $prev = null;

        foreach ($points as $p) {
            $idling = (float) $p['speed'] < $this->movingSpeedKmh && $p['ignition'] === true;
            $gap = $prev && ($p['t'] - $prev['t']) > $this->maxGapMinutes * 60;

            if ($current && (! $idling || $gap)) {
                // The idle period lasts until this point (the vehicle moved off / engine went off), unless data stopped
                $current['end_t'] = $gap ? $prev['t'] : $p['t'];
                if ($current['end_t'] - $current['start_t'] >= $this->idleMinMinutes * 60) {
                    $events[] = $this->closeEvent($current);
                }
                $current = null;
            }
            if ($idling && ! $current) {
                $current = ['start_t' => $p['t'], 'end_t' => $p['t'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'sources' => []];
            }
            if ($current) {
                $current['end_t'] = $p['t'];
                $current['sources'][$p['source'] ?? 'device'] = true;
            }
            $prev = $p;
        }
        if ($current && $current['end_t'] - $current['start_t'] >= $this->idleMinMinutes * 60) {
            $events[] = $this->closeEvent($current);
        }

        return $events;
    }

    private function closeEvent(array $e): array
    {
        $e['duration_s'] = max(0, $e['end_t'] - $e['start_t']);
        $e['source'] = self::source(array_keys($e['sources']));
        unset($e['sources']);

        return $e;
    }

    /** 'device', 'simulated', or 'mixed' (mixed is never shown as real). */
    public static function source(array $sources): string
    {
        return count($sources) === 1 ? (string) $sources[0] : (count($sources) === 0 ? 'device' : 'mixed');
    }
}
