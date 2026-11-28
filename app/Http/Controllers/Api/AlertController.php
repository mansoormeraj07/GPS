<?php

namespace App\Http\Controllers\Api;

use App\Enums\AlertType;
use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Models\Alert;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** /api/v1/alerts – the caller's own company's alerts. */
class AlertController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Alert::class);
        $data = $request->validate([
            'type' => ['nullable', Rule::enum(AlertType::class)],
            'vehicle' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'unread' => ['nullable', 'boolean'],
        ]);
        $vehicle = ! empty($data['vehicle']) ? Vehicle::where('uid', $data['vehicle'])->firstOrFail() : null;

        return AlertResource::collection(Alert::query()
            ->with(['vehicle:id,uid,registration_no', 'geofence:id,uid,name'])
            ->when($data['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($vehicle, fn ($q) => $q->where('vehicle_id', $vehicle->id))
            ->when($data['from'] ?? null, fn ($q, $d) => $q->where('occurred_at', '>=', Carbon::parse($d)->utc()))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('occurred_at', '<=', Carbon::parse($d)->utc()))
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->paginate(50));
    }

    public function read(Request $request, string $alert): AlertResource
    {
        $model = Alert::where('uid', $alert)->firstOrFail();
        Gate::authorize('update', $model);
        if (! $model->read_at) {
            $model->forceFill(['read_at' => now(), 'read_by' => $request->user()->id])->save();
        }

        return new AlertResource($model->load(['vehicle', 'geofence']));
    }

    public function readAll(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Alert::class);

        return response()->json(['marked' => Alert::unread()->update(['read_at' => now(), 'read_by' => $request->user()->id])]);
    }
}
