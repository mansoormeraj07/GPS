<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Driver;
use App\Models\GpsDevice;
use App\Models\Vehicle;
use App\Services\DeviceAssignmentService;
use App\Services\DriverAssignmentService;
use App\Services\VehicleService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * /api/v1/vehicles – the caller's own company's vehicles.
 *
 * How isolation works here:
 *  - Vehicle uses BelongsToCompany, so  Vehicle::where(...)  only ever searches the caller's company.
 *  - A vehicle ID from another company is simply "not found" (404).
 *  - VehiclePolicy additionally checks the company and the role for every action.
 */
class VehicleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Vehicle::class);

        $search = trim((string) $request->query('search'));

        // Note: a ?company_id=... parameter is ignored – there is nothing here that reads it.
        $vehicles = Vehicle::query()
            ->with(['gpsDevice', 'currentDriver'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('registration_no', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderBy('registration_no')
            ->paginate(min(200, max(1, (int) $request->query('per_page', 50))));

        return VehicleResource::collection($vehicles);
    }

    public function store(VehicleRequest $request, VehicleService $service): JsonResponse
    {
        Gate::authorize('create', Vehicle::class);

        // Only validated fields are used; company_id comes from the logged-in user (BelongsToCompany).
        $vehicle = $service->create($request->user()->company, $request->validated());

        return (new VehicleResource($vehicle))->response()->setStatusCode(201);
    }

    public function show(string $vehicle): VehicleResource
    {
        $model = $this->find($vehicle);
        Gate::authorize('view', $model);

        return new VehicleResource($model->load(['gpsDevice', 'currentDriver']));
    }

    public function update(VehicleRequest $request, string $vehicle): VehicleResource
    {
        $model = $this->find($vehicle);
        Gate::authorize('update', $model);

        $model->fill($request->validated());
        $changes = array_keys($model->getDirty());
        $model->save();
        Audit::log('vehicle.updated', $model, ['fields' => $changes]);

        return new VehicleResource($model->load(['gpsDevice', 'currentDriver']));
    }

    public function destroy(Request $request, string $vehicle, VehicleService $service): JsonResponse
    {
        $model = $this->find($vehicle);
        Gate::authorize('delete', $model);

        $service->delete($model, $request->user()->id);   // soft delete; device and driver are freed

        return response()->json(null, 204);
    }

    /** PUT /api/v1/vehicles/{id}/device  {"device_id": "<gps device id>"} – install a device lent to my company. */
    public function assignDevice(Request $request, string $vehicle, DeviceAssignmentService $service): VehicleResource
    {
        $model = $this->find($vehicle);
        Gate::authorize('assign', $model);
        $data = $request->validate(['device_id' => ['required', 'string']]);

        $device = GpsDevice::where('uid', $data['device_id'])->firstOrFail();   // 404 if not my company's device
        $service->install($device, $model, $request->user()->id);

        return new VehicleResource($model->fresh(['gpsDevice', 'currentDriver']));
    }

    /** DELETE /api/v1/vehicles/{id}/device – take the device out (it stays a spare device of my company). */
    public function removeDevice(Request $request, string $vehicle, DeviceAssignmentService $service): VehicleResource
    {
        $model = $this->find($vehicle);
        Gate::authorize('assign', $model);

        $device = GpsDevice::where('vehicle_id', $model->id)->firstOrFail();
        $service->uninstall($device, $request->user()->id);

        return new VehicleResource($model->fresh(['gpsDevice', 'currentDriver']));
    }

    /** PUT /api/v1/vehicles/{id}/driver  {"driver_id": "<driver id>" or null} */
    public function assignDriver(Request $request, string $vehicle, DriverAssignmentService $service): VehicleResource
    {
        $model = $this->find($vehicle);
        Gate::authorize('assign', $model);
        $data = $request->validate(['driver_id' => ['present', 'nullable', 'string']]);

        $driver = $data['driver_id'] ? Driver::where('uid', $data['driver_id'])->firstOrFail() : null;   // 404 if not my company's driver
        $service->assign($model, $driver, $request->user()->id);

        return new VehicleResource($model->fresh(['gpsDevice', 'currentDriver']));
    }

    /** Finds a vehicle by its public id INSIDE the caller's company, or answers 404. */
    private function find(string $uid): Vehicle
    {
        return Vehicle::where('uid', $uid)->firstOrFail();
    }
}
