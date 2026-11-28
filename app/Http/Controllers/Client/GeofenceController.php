<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\GeofenceRequest;
use App\Models\Alert;
use App\Models\Geofence;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Company users: draw areas (geofences) on the map. Every vehicle of the company
 * raises an alert when it enters or leaves an active geofence.
 * Geofence lookups are limited to the user's company automatically.
 */
class GeofenceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Geofence::class);
        $geofences = Geofence::orderBy('name')->get();

        $inside = DB::table('geofence_vehicle_states')
            ->whereIn('geofence_id', $geofences->pluck('id'))
            ->where('inside', true)
            ->selectRaw('geofence_id, count(*) as n')
            ->groupBy('geofence_id')
            ->pluck('n', 'geofence_id');

        $alerts = Alert::whereIn('geofence_id', $geofences->pluck('id'))
            ->where('occurred_at', '>=', now()->subDay())
            ->selectRaw('geofence_id, count(*) as n')
            ->groupBy('geofence_id')
            ->pluck('n', 'geofence_id');

        return view('client.geofences.index', [
            'area' => 'client',
            'geofences' => $geofences,
            'inside' => $inside,
            'alerts24h' => $alerts,
            'mapShapes' => $geofences->map->toMapArray()->values(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Geofence::class);

        return view('client.geofences.form', [
            'area' => 'client',
            'geofence' => new Geofence(['type' => 'circle', 'radius_m' => 500, 'color' => '#2f7bff', 'alert_on_enter' => true, 'alert_on_exit' => true, 'is_active' => true]),
            'others' => Geofence::orderBy('name')->get()->map->toMapArray()->values(),
        ]);
    }

    public function store(GeofenceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Geofence::class);
        $geofence = Geofence::create($request->shape() + ['created_by' => $request->user()->id]);   // company_id set automatically
        Audit::log('geofence.created', $geofence, ['name' => $geofence->name, 'type' => $geofence->type]);

        return redirect()->route('client.geofences.index')->with('success', "Geofence \"{$geofence->name}\" saved. Alerts start with the next GPS positions.");
    }

    public function edit(string $geofence): View
    {
        $model = $this->find($geofence);
        Gate::authorize('update', $model);

        return view('client.geofences.form', [
            'area' => 'client',
            'geofence' => $model,
            'others' => Geofence::whereKeyNot($model->id)->orderBy('name')->get()->map->toMapArray()->values(),
        ]);
    }

    public function update(GeofenceRequest $request, string $geofence): RedirectResponse
    {
        $model = $this->find($geofence);
        Gate::authorize('update', $model);

        $model->fill($request->shape());
        $shapeChanged = $model->isDirty(['type', 'center_lat', 'center_lng', 'radius_m', 'polygon']);
        $changes = array_keys($model->getDirty());
        $model->save();

        if ($shapeChanged) {
            // New shape: start fresh, so the change itself does not raise entry/exit alerts
            DB::table('geofence_vehicle_states')->where('geofence_id', $model->id)->delete();
        }
        Audit::log('geofence.updated', $model, ['fields' => $changes]);

        return redirect()->route('client.geofences.index')->with('success', 'Geofence saved.');
    }

    public function destroy(string $geofence): RedirectResponse
    {
        $model = $this->find($geofence);
        Gate::authorize('delete', $model);
        $model->delete();   // states are removed by the database; old alerts keep the geofence name
        Audit::log('geofence.deleted', $model, ['name' => $model->name]);

        return redirect()->route('client.geofences.index')->with('success', "Geofence \"{$model->name}\" deleted.");
    }

    private function find(string $uid): Geofence
    {
        return Geofence::where('uid', $uid)->firstOrFail();
    }
}
