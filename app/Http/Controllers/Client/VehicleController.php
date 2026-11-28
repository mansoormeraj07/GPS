<?php

namespace App\Http\Controllers\Client;

use App\Enums\DeviceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VehicleRequest;
use App\Models\DeviceAssignment;
use App\Models\Driver;
use App\Models\GpsDevice;
use App\Models\Vehicle;
use App\Services\DeviceAssignmentService;
use App\Services\DriverAssignmentService;
use App\Services\VehicleService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Company users: their own vehicles, plus installing GPS devices and assigning drivers.
 * Every lookup (Vehicle, Driver, GpsDevice) is limited to the user's company automatically;
 * another company's id answers 404.
 */
class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Vehicle::class);
        $search = trim((string) $request->query('search'));

        $vehicles = Vehicle::query()
            ->with(['gpsDevice', 'currentDriver'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('registration_no', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderBy('registration_no')
            ->paginate(25)
            ->withQueryString();

        return view('client.vehicles.index', [
            'area' => 'client',
            'vehicles' => $vehicles,
            'search' => $search,
            'company' => $request->user()->company,
            'total' => Vehicle::count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Vehicle::class);

        return view('client.vehicles.form', ['area' => 'client', 'vehicle' => new Vehicle(['type' => 'truck', 'status' => 'active', 'speed_limit_kmh' => 120])]);
    }

    public function store(VehicleRequest $request, VehicleService $service): RedirectResponse
    {
        Gate::authorize('create', Vehicle::class);
        $vehicle = $service->create($request->user()->company, $request->validated());

        return redirect()->route('client.vehicles.show', $vehicle->uid)->with('success', "Vehicle {$vehicle->registration_no} added. Now install a GPS device and assign a driver.");
    }

    public function show(string $vehicle): View
    {
        $model = $this->find($vehicle);
        Gate::authorize('view', $model);
        $model->load(['gpsDevice.deviceModel', 'currentDriver']);

        return view('client.vehicles.show', [
            'area' => 'client',
            'vehicle' => $model,
            // Spare devices: lent to this company, not in any vehicle
            'spareDevices' => GpsDevice::where('status', DeviceStatus::Assigned->value)->whereNull('vehicle_id')->orderBy('imei')->get(),
            'drivers' => Driver::where('status', 'active')->with('currentVehicle')->orderBy('name')->get(),
            'driverHistory' => $model->driverAssignments()->with('driver')->orderByDesc('assigned_at')->limit(10)->get(),
            'deviceHistory' => DeviceAssignment::where('company_id', $model->company_id)   // never other companies' rows
                ->where('vehicle_id', $model->id)->with('device')->orderByDesc('assigned_at')->limit(10)->get(),
            'lastPosition' => $model->positions()->latest('recorded_at')->first(),
        ]);
    }

    public function edit(string $vehicle): View
    {
        $model = $this->find($vehicle);
        Gate::authorize('update', $model);

        return view('client.vehicles.form', ['area' => 'client', 'vehicle' => $model]);
    }

    public function update(VehicleRequest $request, string $vehicle): RedirectResponse
    {
        $model = $this->find($vehicle);
        Gate::authorize('update', $model);

        $model->fill($request->validated());
        $changes = array_keys($model->getDirty());
        $model->save();
        Audit::log('vehicle.updated', $model, ['fields' => $changes]);

        return redirect()->route('client.vehicles.show', $model->uid)->with('success', 'Vehicle saved.');
    }

    public function destroy(Request $request, string $vehicle, VehicleService $service): RedirectResponse
    {
        $model = $this->find($vehicle);
        Gate::authorize('delete', $model);
        $service->delete($model, $request->user()->id);

        return redirect()->route('client.vehicles.index')->with('success', "Vehicle {$model->registration_no} deleted. Its GPS device is now a spare device.");
    }

    public function assignDevice(Request $request, string $vehicle, DeviceAssignmentService $service): RedirectResponse
    {
        $model = $this->find($vehicle);
        Gate::authorize('assign', $model);
        $data = $request->validate(['device' => ['required', 'string']]);

        // Only devices lent to MY company can be found here
        $device = GpsDevice::where('uid', $data['device'])->firstOrFail();
        $service->install($device, $model, $request->user()->id);

        return back()->with('success', "GPS device {$device->imei} installed in {$model->registration_no}.");
    }

    public function removeDevice(Request $request, string $vehicle, DeviceAssignmentService $service): RedirectResponse
    {
        $model = $this->find($vehicle);
        Gate::authorize('assign', $model);

        $device = GpsDevice::where('vehicle_id', $model->id)->firstOrFail();
        $service->uninstall($device, $request->user()->id);

        return back()->with('success', 'GPS device removed. It is now a spare device of your company.');
    }

    public function assignDriver(Request $request, string $vehicle, DriverAssignmentService $service): RedirectResponse
    {
        $model = $this->find($vehicle);
        Gate::authorize('assign', $model);
        $data = $request->validate(['driver' => ['nullable', 'string']]);

        $driver = ! empty($data['driver']) ? Driver::where('uid', $data['driver'])->firstOrFail() : null;
        $service->assign($model, $driver, $request->user()->id);

        return back()->with('success', $driver ? "{$driver->name} now drives {$model->registration_no}." : 'Driver removed from the vehicle.');
    }

    private function find(string $uid): Vehicle
    {
        return Vehicle::where('uid', $uid)->firstOrFail();
    }
}
