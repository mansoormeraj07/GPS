<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Tracking\LiveFleet;
use App\Tracking\TrackRepository;
use App\Tracking\TripDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** /api/v1/live and /api/v1/vehicles/{id}/trips – the caller's own company only. */
class TrackingController extends Controller
{
    public function live(LiveFleet $fleet): JsonResponse
    {
        Gate::authorize('viewAny', Vehicle::class);

        return response()->json(['data' => $fleet->build(Vehicle::query())['vehicles'], 'generated_at' => now()->toIso8601String()]);
    }

    /** GET /api/v1/vehicles/{id}/trips?from=2026-10-30T00:00:00Z&to=2026-10-30T23:59:59Z (max 7 days) */
    public function trips(Request $request, TrackRepository $tracks, string $vehicle): JsonResponse
    {
        $model = Vehicle::where('uid', $vehicle)->firstOrFail();
        Gate::authorize('view', $model);

        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $to = isset($data['to']) ? Carbon::parse($data['to'])->utc() : now()->utc();
        $from = isset($data['from']) ? Carbon::parse($data['from'])->utc() : $to->copy()->subDay();
        if ($from->gte($to) || $from->diffInDays($to) > 7) {
            throw ValidationException::withMessages(['from' => 'Choose a period of up to 7 days, with "from" before "to".']);
        }

        $trips = TripDetector::fromConfig()->detect($tracks->points($model, $from, $to));

        return response()->json([
            'data' => array_map(fn ($t) => [
                'start_at' => Carbon::createFromTimestampUTC($t['start_t'])->toIso8601String(),
                'end_at' => Carbon::createFromTimestampUTC($t['end_t'])->toIso8601String(),
                'start' => ['latitude' => $t['start_lat'], 'longitude' => $t['start_lng']],
                'end' => ['latitude' => $t['end_lat'], 'longitude' => $t['end_lng']],
                'distance_km' => $t['distance_km'],
                'duration_s' => $t['duration_s'],
                'idle_s' => $t['idle_s'],
                'max_speed_kmh' => $t['max_speed_kmh'],
                'avg_speed_kmh' => $t['avg_speed_kmh'],
                'in_progress' => $t['in_progress'],
                'source' => $t['source'],
            ], $trips),
            'meta' => ['vehicle_id' => $model->uid, 'from' => $from->toIso8601String(), 'to' => $to->toIso8601String()],
        ]);
    }
}
