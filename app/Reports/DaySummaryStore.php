<?php

namespace App\Reports;

use App\Models\Vehicle;
use App\Models\VehicleDaySummary;
use App\Tracking\TrackRepository;
use Illuminate\Support\Carbon;

/**
 * Daily totals of one vehicle, cached in vehicle_day_summaries.
 * A finished day (ended more than an hour ago) is computed once and then read from the
 * table; today is recomputed every time. Monthly reports therefore stay fast.
 */
class DaySummaryStore
{
    public function __construct(private TrackRepository $tracks) {}

    /**
     * @param  Carbon  $day  any time on that day, in the company's time zone
     * @return array summary row (see DayAnalyzer::analyze()['days'][...]) + 'day'
     */
    public function get(Vehicle $vehicle, Carbon $day, string $tz, int $speedLimit, bool $refresh = false): array
    {
        $date = $day->copy()->setTimezone($tz)->toDateString();

        if (! $refresh) {
            $cached = VehicleDaySummary::where('vehicle_id', $vehicle->id)->whereDate('day', $date)->first();
            if ($cached && $cached->is_final && $cached->timezone === $tz && $cached->speed_limit_kmh === $speedLimit) {
                return $this->fromModel($cached);
            }
        }

        [$start, $end] = self::dayBounds($date, $tz);
        $points = $this->tracks->points($vehicle, $start, $end);
        $analysis = DayAnalyzer::fromConfig()->analyze($points, $speedLimit, $tz);
        $d = $analysis['days'][$date] ?? null;

        $row = [
            'company_id' => $vehicle->company_id,
            'timezone' => $tz,
            'speed_limit_kmh' => $speedLimit,
            'distance_km' => $d['distance_km'] ?? 0,
            'driving_s' => $d['driving_s'] ?? 0,
            'idle_s' => $d['idle_s'] ?? 0,
            'trips' => $d['trips'] ?? 0,
            'max_speed_kmh' => $d['max_speed_kmh'] ?? 0,
            'overspeed_count' => $d['overspeed_count'] ?? 0,
            'overspeed_s' => $d['overspeed_s'] ?? 0,
            'first_move_at' => isset($d['first_move_t']) ? Carbon::createFromTimestampUTC($d['first_move_t']) : null,
            'last_move_at' => isset($d['last_move_t']) ? Carbon::createFromTimestampUTC($d['last_move_t']) : null,
            'points' => $d['points'] ?? 0,
            'source' => $d ? $d['source'] : 'none',
            'is_final' => $end->copy()->addHour()->isPast(),
            'computed_at' => now(),
        ];

        $model = VehicleDaySummary::where('vehicle_id', $vehicle->id)->whereDate('day', $date)->first()
            ?? new VehicleDaySummary(['vehicle_id' => $vehicle->id, 'day' => $date]);
        $model->forceFill($row)->save();

        return $this->fromModel($model);
    }

    /** @return array{0: Carbon, 1: Carbon} start and end of a local day, as UTC */
    public static function dayBounds(string $date, string $tz): array
    {
        $start = Carbon::parse($date, $tz)->startOfDay();

        return [$start->copy()->utc(), $start->copy()->endOfDay()->utc()];
    }

    private function fromModel(VehicleDaySummary $m): array
    {
        return [
            'day' => $m->day->toDateString(),
            'distance_km' => (float) $m->distance_km,
            'driving_s' => (int) $m->driving_s,
            'idle_s' => (int) $m->idle_s,
            'trips' => (int) $m->trips,
            'max_speed_kmh' => (float) $m->max_speed_kmh,
            'overspeed_count' => (int) $m->overspeed_count,
            'overspeed_s' => (int) $m->overspeed_s,
            'first_move_t' => $m->first_move_at?->getTimestamp(),
            'last_move_t' => $m->last_move_at?->getTimestamp(),
            'points' => (int) $m->points,
            'source' => (string) $m->source,
        ];
    }
}
