<?php

namespace App\Reports;

use App\Models\Vehicle;
use App\Tracking\TrackRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Builds the six reports from stored GPS points. Always called with vehicles that were
 * already loaded through the company filter, so a report can never include another
 * company's vehicle.
 *
 *   daily      one row per vehicle per day
 *   monthly    one row per vehicle per month
 *   distance   one row per vehicle: total distance in the period
 *   overspeed  every period above the vehicle's speed limit
 *   idle       every period standing still with the engine running (≥ idle_min_minutes)
 *   trips      every trip
 *
 * Days are processed one at a time (memory stays small on shared hosting).
 * A trip that crosses midnight is counted as two parts, one on each day.
 */
class ReportService
{
    public const TYPES = [
        'daily' => 'Daily vehicle report',
        'monthly' => 'Monthly vehicle report',
        'distance' => 'Distance report',
        'overspeed' => 'Overspeed report',
        'idle' => 'Idle report',
        'trips' => 'Trip report',
    ];

    public const MAX_ROWS = 5000;

    public function __construct(private DaySummaryStore $summaries, private TrackRepository $tracks) {}

    /**
     * @param  Collection<int, Vehicle>  $vehicles
     * @param  Carbon  $from  first day (company time zone)
     * @param  Carbon  $to    last day (company time zone)
     */
    public function run(string $type, Collection $vehicles, Carbon $from, Carbon $to, string $tz): ReportResult
    {
        if (! isset(self::TYPES[$type])) {
            throw new InvalidArgumentException("Unknown report type {$type}");
        }

        $days = $this->days($from, $to, $tz);
        $result = match ($type) {
            'daily' => $this->daily($vehicles, $days, $tz),
            'monthly' => $this->monthly($vehicles, $days, $tz),
            'distance' => $this->distance($vehicles, $days, $tz),
            default => $this->events($type, $vehicles, $days, $tz),
        };

        foreach ($result->rows as $row) {
            if (in_array($row['source'] ?? null, ['simulated', 'mixed'], true)) {
                $result->hasSimulated = true;
                break;
            }
        }

        return $result;
    }

    public static function speedLimit(Vehicle $vehicle): int
    {
        return (int) ($vehicle->speed_limit_kmh ?: config('trackpro.reports.default_speed_limit_kmh', 80));
    }

    // ------------------------------------------------------------------ summary reports

    private function daily(Collection $vehicles, array $days, string $tz): ReportResult
    {
        $rows = [];
        $truncated = false;
        foreach ($vehicles as $vehicle) {
            foreach ($days as $day) {
                $s = $this->summaries->get($vehicle, $day, $tz, self::speedLimit($vehicle));
                if ($s['points'] === 0) {
                    continue;   // no data that day: no row
                }
                if (count($rows) >= self::MAX_ROWS) {
                    $truncated = true;
                    break 2;
                }
                $rows[] = [
                    'date' => $s['day'],
                    'vehicle' => $vehicle->registration_no,
                    'distance_km' => $s['distance_km'],
                    'driving_s' => $s['driving_s'],
                    'idle_s' => $s['idle_s'],
                    'trips' => $s['trips'],
                    'max_speed_kmh' => $s['max_speed_kmh'],
                    'overspeed_count' => $s['overspeed_count'],
                    'first_move_t' => $s['first_move_t'],
                    'last_move_t' => $s['last_move_t'],
                    'source' => $s['source'],
                ];
            }
        }
        usort($rows, fn ($a, $b) => [$a['date'], $a['vehicle']] <=> [$b['date'], $b['vehicle']]);

        return new ReportResult('daily', self::TYPES['daily'], [
            ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
            ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text'],
            ['key' => 'distance_km', 'label' => 'Distance', 'type' => 'km'],
            ['key' => 'driving_s', 'label' => 'Driving time', 'type' => 'duration'],
            ['key' => 'idle_s', 'label' => 'Idle time', 'type' => 'duration'],
            ['key' => 'trips', 'label' => 'Trips', 'type' => 'int'],
            ['key' => 'max_speed_kmh', 'label' => 'Max speed', 'type' => 'speed'],
            ['key' => 'overspeed_count', 'label' => 'Overspeeds', 'type' => 'int'],
            ['key' => 'first_move_t', 'label' => 'First move', 'type' => 'time'],
            ['key' => 'last_move_t', 'label' => 'Last stop', 'type' => 'time'],
            ['key' => 'source', 'label' => 'Data', 'type' => 'source'],
        ], $rows, $this->totals($rows, ['distance_km', 'driving_s', 'idle_s', 'trips', 'overspeed_count'], 'date', 'max_speed_kmh'), truncated: $truncated);
    }

    private function monthly(Collection $vehicles, array $days, string $tz): ReportResult
    {
        $rows = [];
        foreach ($vehicles as $vehicle) {
            $months = [];
            foreach ($days as $day) {
                $s = $this->summaries->get($vehicle, $day, $tz, self::speedLimit($vehicle));
                if ($s['points'] === 0) {
                    continue;
                }
                $m = substr($s['day'], 0, 7);
                $months[$m] ??= ['month' => $m, 'vehicle' => $vehicle->registration_no, 'active_days' => 0, 'distance_km' => 0.0,
                    'driving_s' => 0, 'idle_s' => 0, 'trips' => 0, 'max_speed_kmh' => 0.0, 'overspeed_count' => 0, 'sources' => []];
                $row = &$months[$m];
                $row['active_days'] += $s['trips'] > 0 ? 1 : 0;
                $row['distance_km'] += $s['distance_km'];
                $row['driving_s'] += $s['driving_s'];
                $row['idle_s'] += $s['idle_s'];
                $row['trips'] += $s['trips'];
                $row['max_speed_kmh'] = max($row['max_speed_kmh'], $s['max_speed_kmh']);
                $row['overspeed_count'] += $s['overspeed_count'];
                $row['sources'][$s['source']] = true;
                unset($row);
            }
            foreach ($months as $row) {
                $row['distance_km'] = round($row['distance_km'], 2);
                $row['avg_km_per_day'] = $row['active_days'] ? round($row['distance_km'] / $row['active_days'], 1) : 0.0;
                $row['source'] = $this->mergeSources(array_keys($row['sources']));
                unset($row['sources']);
                $rows[] = $row;
            }
        }
        usort($rows, fn ($a, $b) => [$a['month'], $a['vehicle']] <=> [$b['month'], $b['vehicle']]);

        return new ReportResult('monthly', self::TYPES['monthly'], [
            ['key' => 'month', 'label' => 'Month', 'type' => 'month'],
            ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text'],
            ['key' => 'active_days', 'label' => 'Days driven', 'type' => 'int'],
            ['key' => 'distance_km', 'label' => 'Distance', 'type' => 'km'],
            ['key' => 'avg_km_per_day', 'label' => 'Avg per day driven', 'type' => 'km'],
            ['key' => 'driving_s', 'label' => 'Driving time', 'type' => 'duration'],
            ['key' => 'idle_s', 'label' => 'Idle time', 'type' => 'duration'],
            ['key' => 'trips', 'label' => 'Trips', 'type' => 'int'],
            ['key' => 'max_speed_kmh', 'label' => 'Max speed', 'type' => 'speed'],
            ['key' => 'overspeed_count', 'label' => 'Overspeeds', 'type' => 'int'],
            ['key' => 'source', 'label' => 'Data', 'type' => 'source'],
        ], $rows, $this->totals($rows, ['active_days', 'distance_km', 'driving_s', 'idle_s', 'trips', 'overspeed_count'], 'month', 'max_speed_kmh'));
    }

    private function distance(Collection $vehicles, array $days, string $tz): ReportResult
    {
        $rows = [];
        foreach ($vehicles as $vehicle) {
            $row = ['vehicle' => $vehicle->registration_no, 'name' => (string) $vehicle->name, 'distance_km' => 0.0, 'active_days' => 0,
                'trips' => 0, 'driving_s' => 0, 'sources' => []];
            foreach ($days as $day) {
                $s = $this->summaries->get($vehicle, $day, $tz, self::speedLimit($vehicle));
                if ($s['points'] === 0) {
                    continue;
                }
                $row['distance_km'] += $s['distance_km'];
                $row['active_days'] += $s['trips'] > 0 ? 1 : 0;
                $row['trips'] += $s['trips'];
                $row['driving_s'] += $s['driving_s'];
                $row['sources'][$s['source']] = true;
            }
            $row['distance_km'] = round($row['distance_km'], 2);
            $row['avg_km_per_day'] = $row['active_days'] ? round($row['distance_km'] / $row['active_days'], 1) : 0.0;
            $row['source'] = $row['sources'] ? $this->mergeSources(array_keys($row['sources'])) : 'none';
            unset($row['sources']);
            $rows[] = $row;
        }
        usort($rows, fn ($a, $b) => $b['distance_km'] <=> $a['distance_km']);

        return new ReportResult('distance', self::TYPES['distance'], [
            ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text'],
            ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['key' => 'distance_km', 'label' => 'Distance', 'type' => 'km'],
            ['key' => 'active_days', 'label' => 'Days driven', 'type' => 'int'],
            ['key' => 'avg_km_per_day', 'label' => 'Avg per day driven', 'type' => 'km'],
            ['key' => 'trips', 'label' => 'Trips', 'type' => 'int'],
            ['key' => 'driving_s', 'label' => 'Driving time', 'type' => 'duration'],
            ['key' => 'source', 'label' => 'Data', 'type' => 'source'],
        ], $rows, $this->totals($rows, ['distance_km', 'active_days', 'trips', 'driving_s'], 'vehicle'));
    }

    // ------------------------------------------------------------------ event reports (from raw GPS points)

    private function events(string $type, Collection $vehicles, array $days, string $tz): ReportResult
    {
        $rows = [];
        $truncated = false;
        $analyzer = DayAnalyzer::fromConfig();

        foreach ($vehicles as $vehicle) {
            $limit = self::speedLimit($vehicle);
            foreach ($days as $day) {
                [$start, $end] = DaySummaryStore::dayBounds($day->toDateString(), $tz);
                $points = $this->tracks->points($vehicle, $start, $end);
                if (! $points) {
                    continue;
                }
                $a = $analyzer->analyze($points, $limit, $tz);

                foreach ($a[$type === 'trips' ? 'trips' : $type] as $e) {
                    if (count($rows) >= self::MAX_ROWS) {
                        $truncated = true;
                        break 3;
                    }
                    $rows[] = match ($type) {
                        'overspeed' => [
                            'vehicle' => $vehicle->registration_no, 'start_t' => $e['start_t'], 'end_t' => $e['end_t'],
                            'duration_s' => $e['duration_s'], 'max_speed_kmh' => $e['max_speed_kmh'], 'limit_kmh' => $limit,
                            'over_by_kmh' => round($e['max_speed_kmh'] - $limit, 1), 'location' => [$e['lat'], $e['lng']], 'source' => $e['source'],
                        ],
                        'idle' => [
                            'vehicle' => $vehicle->registration_no, 'start_t' => $e['start_t'], 'end_t' => $e['end_t'],
                            'duration_s' => $e['duration_s'], 'location' => [$e['lat'], $e['lng']], 'source' => $e['source'],
                        ],
                        default => [
                            'vehicle' => $vehicle->registration_no, 'start_t' => $e['start_t'], 'end_t' => $e['end_t'],
                            'from' => [$e['start_lat'], $e['start_lng']], 'to' => [$e['end_lat'], $e['end_lng']],
                            'distance_km' => $e['distance_km'], 'duration_s' => $e['duration_s'], 'idle_s' => $e['idle_s'],
                            'max_speed_kmh' => $e['max_speed_kmh'], 'avg_speed_kmh' => $e['avg_speed_kmh'], 'source' => $e['source'],
                        ],
                    };
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a['start_t'], $a['vehicle']] <=> [$b['start_t'], $b['vehicle']]);

        return match ($type) {
            'overspeed' => new ReportResult('overspeed', self::TYPES['overspeed'], [
                ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text'],
                ['key' => 'start_t', 'label' => 'Start', 'type' => 'datetime'],
                ['key' => 'end_t', 'label' => 'End', 'type' => 'time'],
                ['key' => 'duration_s', 'label' => 'Duration', 'type' => 'duration'],
                ['key' => 'max_speed_kmh', 'label' => 'Max speed', 'type' => 'speed'],
                ['key' => 'limit_kmh', 'label' => 'Limit', 'type' => 'speed'],
                ['key' => 'over_by_kmh', 'label' => 'Over by', 'type' => 'speed'],
                ['key' => 'location', 'label' => 'Location', 'type' => 'coords'],
                ['key' => 'source', 'label' => 'Data', 'type' => 'source'],
            ], $rows, $this->totals($rows, ['duration_s'], 'vehicle', 'max_speed_kmh', countKey: 'start_t'), truncated: $truncated),
            'idle' => new ReportResult('idle', self::TYPES['idle'], [
                ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text'],
                ['key' => 'start_t', 'label' => 'Start', 'type' => 'datetime'],
                ['key' => 'end_t', 'label' => 'End', 'type' => 'time'],
                ['key' => 'duration_s', 'label' => 'Duration', 'type' => 'duration'],
                ['key' => 'location', 'label' => 'Location', 'type' => 'coords'],
                ['key' => 'source', 'label' => 'Data', 'type' => 'source'],
            ], $rows, $this->totals($rows, ['duration_s'], 'vehicle', countKey: 'start_t'), truncated: $truncated,
                notes: ['Idle = engine on, standing still for at least '.config('trackpro.reports.idle_min_minutes', 5).' minutes. Devices that do not report ignition are not included.']),
            default => new ReportResult('trips', self::TYPES['trips'], [
                ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text'],
                ['key' => 'start_t', 'label' => 'Start', 'type' => 'datetime'],
                ['key' => 'end_t', 'label' => 'End', 'type' => 'time'],
                ['key' => 'from', 'label' => 'From', 'type' => 'coords'],
                ['key' => 'to', 'label' => 'To', 'type' => 'coords'],
                ['key' => 'distance_km', 'label' => 'Distance', 'type' => 'km'],
                ['key' => 'duration_s', 'label' => 'Duration', 'type' => 'duration'],
                ['key' => 'idle_s', 'label' => 'Idle', 'type' => 'duration'],
                ['key' => 'max_speed_kmh', 'label' => 'Max speed', 'type' => 'speed'],
                ['key' => 'avg_speed_kmh', 'label' => 'Avg speed', 'type' => 'speed'],
                ['key' => 'source', 'label' => 'Data', 'type' => 'source'],
            ], $rows, $this->totals($rows, ['distance_km', 'duration_s', 'idle_s'], 'vehicle', 'max_speed_kmh', countKey: 'start_t'), truncated: $truncated,
                notes: ['A trip that continues past midnight is shown as two parts, one on each day.']),
        };
    }

    // ------------------------------------------------------------------ helpers

    /** @return Carbon[] one Carbon per local day, from..to inclusive */
    private function days(Carbon $from, Carbon $to, string $tz): array
    {
        $days = [];
        $d = Carbon::parse($from->toDateString(), $tz)->startOfDay();
        $last = Carbon::parse($to->toDateString(), $tz)->startOfDay();
        $today = now($tz)->startOfDay();
        if ($last->gt($today)) {
            $last = $today;   // no future days
        }
        for (; $d->lte($last); $d->addDay()) {
            $days[] = $d->copy();
        }

        return $days;
    }

    /**
     * Totals row: sums of $sum keys, max of $max key, "Total" label in $labelKey,
     * and optionally a count of rows shown in $countKey.
     */
    private function totals(array $rows, array $sum, string $labelKey, ?string $max = null, ?string $countKey = null): ?array
    {
        if (! $rows) {
            return null;
        }
        $t = [$labelKey => 'Total'];
        foreach ($sum as $key) {
            $t[$key] = array_sum(array_column($rows, $key));
            if (is_float($t[$key])) {
                $t[$key] = round($t[$key], 2);
            }
        }
        if ($max) {
            $t[$max] = max(array_column($rows, $max));
        }
        if ($countKey) {
            $t[$labelKey] = 'Total ('.count($rows).')';
        }

        return $t;
    }

    private function mergeSources(array $sources): string
    {
        $sources = array_values(array_diff($sources, ['none']));

        return DayAnalyzer::source($sources);
    }
}
