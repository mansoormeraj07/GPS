<?php

namespace App\Http\Controllers\Client;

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
use Illuminate\View\View;

/**
 * Company users: live tracking, trip history and route playback.
 * Every Vehicle query is limited to the user's company automatically (BelongsToCompany),
 * so another company's vehicle id answers 404.
 *
 * Real-time: the live map ASKS for new positions every few seconds (polling).
 * WebSockets (Socket.IO / Laravel Reverb) need a server process running all the time,
 * which cPanel shared hosting does not allow. See README-PHASE5 → "Why polling".
 */
class TrackingController extends Controller
{
    public function live(): View
    {
        Gate::authorize('viewAny', Vehicle::class);

        return view('client.tracking.live', [
            'area' => 'client',
            'dataUrl' => route('client.live.data'),
            'refreshSeconds' => config('trackpro.tracking.refresh_seconds', 10),
        ]);
    }

    /** JSON for the live map (called every few seconds by resources/js/live-tracking.js). */
    public function liveData(LiveFleet $fleet): JsonResponse
    {
        Gate::authorize('viewAny', Vehicle::class);

        return response()->json($fleet->build(Vehicle::query()) + [
            'generated_at' => now()->toIso8601String(),
            'server_ts' => now()->getTimestamp(),
        ]);
    }

    public function trips(Request $request, TrackRepository $tracks): View
    {
        Gate::authorize('viewAny', Vehicle::class);
        $tz = $request->user()->company->timezone ?: 'UTC';

        $data = $request->validate([
            'vehicle' => ['nullable', 'string'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = Carbon::parse($data['from'] ?? now($tz)->toDateString(), $tz)->startOfDay();
        $to = Carbon::parse($data['to'] ?? $from->toDateString(), $tz)->endOfDay();
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }
        if ($from->diffInDays($to) > 7) {
            $to = $from->copy()->addDays(6)->endOfDay();
        }

        $vehicles = Vehicle::orderBy('registration_no')->get(['id', 'uid', 'registration_no', 'name']);
        $vehicle = null;
        $trips = [];

        if (! empty($data['vehicle'])) {
            $vehicle = Vehicle::where('uid', $data['vehicle'])->firstOrFail();   // 404 for other companies
            Gate::authorize('view', $vehicle);
            $trips = TripDetector::fromConfig()->detect($tracks->points($vehicle, $from, $to));
        }

        return view('client.tracking.trips', [
            'area' => 'client',
            'vehicles' => $vehicles,
            'vehicle' => $vehicle,
            'trips' => array_reverse($trips),   // newest first
            'from' => $from,
            'to' => $to,
            'tz' => $tz,
            'totals' => [
                'count' => count($trips),
                'distance_km' => round(array_sum(array_column($trips, 'distance_km')), 1),
                'duration_s' => array_sum(array_column($trips, 'duration_s')),
                'max_speed_kmh' => $trips ? max(array_column($trips, 'max_speed_kmh')) : 0,
            ],
        ]);
    }

    public function playback(Request $request): View
    {
        Gate::authorize('viewAny', Vehicle::class);
        $tz = $request->user()->company->timezone ?: 'UTC';

        $data = $request->validate([
            'vehicle' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $vehicle = ! empty($data['vehicle']) ? Vehicle::where('uid', $data['vehicle'])->firstOrFail() : null;
        if ($vehicle) {
            Gate::authorize('view', $vehicle);
        }

        // Times in the form are the company's local time
        $from = isset($data['from']) ? Carbon::parse($data['from'], $tz) : now($tz)->subHours(2)->startOfMinute();
        $to = isset($data['to']) ? Carbon::parse($data['to'], $tz) : now($tz)->startOfMinute();

        return view('client.tracking.playback', [
            'area' => 'client',
            'vehicles' => Vehicle::orderBy('registration_no')->get(['id', 'uid', 'registration_no', 'name']),
            'vehicle' => $vehicle,
            'from' => $from,
            'to' => $to,
            'tz' => $tz,
            'trackUrl' => $vehicle ? route('client.track.data', ['vehicle' => $vehicle->uid, 'from' => $from->copy()->utc()->toIso8601String(), 'to' => $to->copy()->utc()->toIso8601String()]) : null,
        ]);
    }

    /** JSON: the points of one vehicle between two times, plus its trips (used by route playback). */
    public function trackData(Request $request, TrackRepository $tracks, string $vehicle): JsonResponse
    {
        $model = Vehicle::where('uid', $vehicle)->firstOrFail();
        Gate::authorize('view', $model);

        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date'],
        ]);
        $from = Carbon::parse($data['from'])->utc();
        $to = Carbon::parse($data['to'])->utc();
        if ($to->lte($from)) {
            throw ValidationException::withMessages(['to' => 'The end time must be after the start time.']);
        }
        if ($from->diffInHours($to) > 48) {
            throw ValidationException::withMessages(['to' => 'Playback is limited to 48 hours at a time.']);
        }

        $points = $tracks->points($model, $from, $to);

        return response()->json([
            'vehicle' => ['id' => $model->uid, 'registration_no' => $model->registration_no],
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'truncated' => count($points) >= TrackRepository::MAX_POINTS,
            // Compact rows: [unix time, lat, lng, km/h, heading, ignition 1/0/null, simulated 1/0]
            'points' => array_map(fn ($p) => [
                $p['t'], $p['lat'], $p['lng'], round($p['speed']), $p['heading'],
                $p['ignition'] === null ? null : (int) $p['ignition'],
                $p['source'] === 'simulated' ? 1 : 0,
            ], $points),
            'trips' => TripDetector::fromConfig()->detect($points),
        ]);
    }
}
