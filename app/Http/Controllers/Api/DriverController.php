<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DriverRequest;
use App\Http\Resources\DriverResource;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\DriverAssignmentService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** /api/v1/drivers – the caller's own company's drivers. Another company's driver id answers 404. */
class DriverController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Driver::class);

        return DriverResource::collection(Driver::with('currentVehicle')->orderBy('name')->paginate(50));
    }

    public function store(DriverRequest $request): JsonResponse
    {
        Gate::authorize('create', Driver::class);
        $driver = Driver::create($request->validated());
        Audit::log('driver.created', $driver, ['name' => $driver->name]);

        return (new DriverResource($driver))->response()->setStatusCode(201);
    }

    public function show(string $driver): DriverResource
    {
        $model = $this->find($driver);
        Gate::authorize('view', $model);

        return new DriverResource($model->load('currentVehicle'));
    }

    public function update(DriverRequest $request, string $driver): DriverResource
    {
        $model = $this->find($driver);
        Gate::authorize('update', $model);
        $model->update($request->validated());
        Audit::log('driver.updated', $model);

        return new DriverResource($model->load('currentVehicle'));
    }

    public function destroy(Request $request, string $driver, DriverAssignmentService $assignments): JsonResponse
    {
        $model = $this->find($driver);
        Gate::authorize('delete', $model);

        if ($vehicle = Vehicle::where('current_driver_id', $model->id)->first()) {
            $assignments->assign($vehicle, null, $request->user()->id);
        }
        $model->delete();
        Audit::log('driver.deleted', $model, ['name' => $model->name]);

        return response()->json(null, 204);
    }

    private function find(string $uid): Driver
    {
        return Driver::where('uid', $uid)->firstOrFail();
    }
}
