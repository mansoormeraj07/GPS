<?php

namespace App\Http\Controllers\Client;

use App\Enums\AlertType;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Company users: their company's alerts (geofence, offline, subscription). Filterable by type, vehicle and date. */
class AlertController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Alert::class);
        $tz = $request->user()->company->timezone ?: 'UTC';

        $data = $request->validate([
            'type' => ['nullable', Rule::enum(AlertType::class)],
            'vehicle' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'unread' => ['nullable', 'boolean'],
        ]);

        $vehicle = ! empty($data['vehicle']) ? Vehicle::where('uid', $data['vehicle'])->firstOrFail() : null;   // company-filtered

        $alerts = Alert::query()
            ->with(['vehicle:id,uid,registration_no', 'geofence:id,uid,name'])
            ->when($data['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($vehicle, fn ($q) => $q->where('vehicle_id', $vehicle->id))
            ->when($data['from'] ?? null, fn ($q, $d) => $q->where('occurred_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('occurred_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()))
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('client.alerts.index', [
            'area' => 'client',
            'alerts' => $alerts,
            'types' => AlertType::options(),
            'vehicles' => Vehicle::orderBy('registration_no')->get(['id', 'uid', 'registration_no']),
            'filters' => $data + ['unread' => $request->boolean('unread')],
            'unreadCount' => Alert::unread()->count(),
            'tz' => $tz,
        ]);
    }

    public function read(Request $request, string $alert): RedirectResponse|JsonResponse
    {
        $model = Alert::where('uid', $alert)->firstOrFail();
        Gate::authorize('update', $model);
        if (! $model->read_at) {
            $model->forceFill(['read_at' => now(), 'read_by' => $request->user()->id])->save();
        }

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('viewAny', Alert::class);
        $count = Alert::unread()->update(['read_at' => now(), 'read_by' => $request->user()->id]);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'marked' => $count])
            : back()->with('success', "{$count} alerts marked as read.");
    }

    /** JSON for the bell in the top bar (polled every 60 s by resources/js/alerts-bell.js). */
    public function feed(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Alert::class);
        $tz = $request->user()->company->timezone ?: 'UTC';

        return response()->json([
            'unread' => Alert::unread()->count(),
            'items' => Alert::orderByDesc('occurred_at')->orderByDesc('id')->limit(8)->get()->map(fn (Alert $a) => [
                'id' => $a->uid,
                'title' => $a->title,
                'type' => $a->type->value,
                'icon' => $a->type->icon(),
                'severity' => $a->severity,
                'simulated' => $a->isSimulated(),
                'read' => $a->read_at !== null,
                'time' => $a->occurred_at->copy()->setTimezone($tz)->format('d M, H:i'),
                'ago' => $a->occurred_at->diffForHumans(),
            ]),
        ]);
    }
}
