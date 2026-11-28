<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GpsPositionResource;
use App\Models\GpsPosition;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * GPS history for the caller's own company.
 * GpsPosition also uses BelongsToCompany, so even guessing a position number
 * (e.g. /api/v1/positions/12345) can never return another company's point.
 */
class GpsPositionController extends Controller
{
    /** GET /api/v1/vehicles/{id}/positions?from=2026-10-30T00:00:00Z&to=2026-10-30T23:59:59Z (max 7 days, default last 24 h) */
    public function forVehicle(Request $request, string $vehicle): AnonymousResourceCollection
    {
        $model = Vehicle::where('uid', $vehicle)->firstOrFail();
        Gate::authorize('view', $model);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $to = isset($data['to']) ? Carbon::parse($data['to']) : now();
        $from = isset($data['from']) ? Carbon::parse($data['from']) : $to->copy()->subDay();
        if ($from->gte($to)) {
            throw ValidationException::withMessages(['to' => 'The "to" time must be after the "from" time.']);
        }
        if ($from->lt($to->copy()->subDays(7))) {
            $from = $to->copy()->subDays(7);
        }

        $positions = GpsPosition::query()
            ->where('vehicle_id', $model->id)
            ->whereBetween('recorded_at', [$from, $to])
            ->orderBy('recorded_at')
            ->limit(5000)
            ->get();

        return GpsPositionResource::collection($positions)->additional([
            'meta' => ['vehicle_id' => $model->uid, 'from' => $from->toIso8601String(), 'to' => $to->toIso8601String(), 'count' => $positions->count()],
        ]);
    }

    /** GET /api/v1/positions/latest – newest point of every vehicle (for the live map). */
    public function latest(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Vehicle::class);

        $latestIds = GpsPosition::query()
            ->selectRaw('MAX(id) as id')
            ->whereNotNull('vehicle_id')
            ->groupBy('vehicle_id')
            ->pluck('id');

        $positions = GpsPosition::with('vehicle')->whereIn('id', $latestIds)->get();

        return GpsPositionResource::collection($positions);
    }

    /** GET /api/v1/positions/{number} */
    public function show(int $position): GpsPositionResource
    {
        $model = GpsPosition::with('vehicle')->findOrFail($position);
        Gate::authorize('view', $model);

        return new GpsPositionResource($model);
    }
}
