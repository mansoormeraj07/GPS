<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GeofenceRequest;
use App\Http\Resources\GeofenceResource;
use App\Models\Geofence;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** /api/v1/geofences – the caller's own company's geofences. Another company's geofence id answers 404. */
class GeofenceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Geofence::class);

        return GeofenceResource::collection(Geofence::orderBy('name')->get());
    }

    public function show(string $geofence): GeofenceResource
    {
        $model = $this->find($geofence);
        Gate::authorize('view', $model);

        return new GeofenceResource($model);
    }

    public function store(GeofenceRequest $request): JsonResponse
    {
        Gate::authorize('create', Geofence::class);
        $model = Geofence::create($request->shape() + ['created_by' => $request->user()->id]);
        Audit::log('geofence.created', $model, ['name' => $model->name]);

        return (new GeofenceResource($model))->response()->setStatusCode(201);
    }

    public function update(GeofenceRequest $request, string $geofence): GeofenceResource
    {
        $model = $this->find($geofence);
        Gate::authorize('update', $model);
        $model->fill($request->shape());
        $shapeChanged = $model->isDirty(['type', 'center_lat', 'center_lng', 'radius_m', 'polygon']);
        $model->save();
        if ($shapeChanged) {
            DB::table('geofence_vehicle_states')->where('geofence_id', $model->id)->delete();
        }
        Audit::log('geofence.updated', $model);

        return new GeofenceResource($model);
    }

    public function destroy(string $geofence): JsonResponse
    {
        $model = $this->find($geofence);
        Gate::authorize('delete', $model);
        $model->delete();
        Audit::log('geofence.deleted', $model, ['name' => $model->name]);

        return response()->json(null, 204);
    }

    private function find(string $uid): Geofence
    {
        return Geofence::where('uid', $uid)->firstOrFail();
    }
}
