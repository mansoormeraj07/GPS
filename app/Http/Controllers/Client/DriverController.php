<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\DriverRequest;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\DriverAssignmentService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Company users: their own drivers. Driver lookups are limited to the user's company automatically. */
class DriverController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Driver::class);
        $search = trim((string) $request->query('search'));

        $drivers = Driver::query()
            ->with('currentVehicle')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('license_no', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('client.drivers.index', ['area' => 'client', 'drivers' => $drivers, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Driver::class);

        return view('client.drivers.form', ['area' => 'client', 'driver' => new Driver(['status' => 'active'])]);
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        Gate::authorize('create', Driver::class);
        $driver = Driver::create($request->validated());   // company_id set automatically
        Audit::log('driver.created', $driver, ['name' => $driver->name]);

        return redirect()->route('client.drivers.index')->with('success', "Driver {$driver->name} added.");
    }

    public function edit(string $driver): View
    {
        $model = $this->find($driver);
        Gate::authorize('update', $model);

        return view('client.drivers.form', [
            'area' => 'client',
            'driver' => $model,
            'history' => $model->assignments()->with('vehicle')->orderByDesc('assigned_at')->limit(10)->get(),
        ]);
    }

    public function update(DriverRequest $request, string $driver, DriverAssignmentService $assignments): RedirectResponse
    {
        $model = $this->find($driver);
        Gate::authorize('update', $model);

        $model->fill($request->validated());
        $changes = array_keys($model->getDirty());
        $model->save();

        // An inactive driver cannot stay on a vehicle
        if ($model->status === 'inactive' && ($vehicle = Vehicle::where('current_driver_id', $model->id)->first())) {
            $assignments->assign($vehicle, null, $request->user()->id);
        }
        Audit::log('driver.updated', $model, ['fields' => $changes]);

        return redirect()->route('client.drivers.index')->with('success', 'Driver saved.');
    }

    public function destroy(Request $request, string $driver, DriverAssignmentService $assignments): RedirectResponse
    {
        $model = $this->find($driver);
        Gate::authorize('delete', $model);

        if ($vehicle = Vehicle::where('current_driver_id', $model->id)->first()) {
            $assignments->assign($vehicle, null, $request->user()->id);
        }
        $model->delete();   // soft delete: trips keep their driver name
        Audit::log('driver.deleted', $model, ['name' => $model->name]);

        return redirect()->route('client.drivers.index')->with('success', "Driver {$model->name} removed.");
    }

    private function find(string $uid): Driver
    {
        return Driver::where('uid', $uid)->firstOrFail();
    }
}
