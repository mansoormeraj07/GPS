<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConnectionStatus;
use App\Enums\DeviceStatus;
use App\Gps\ProtocolRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\GpsDeviceRequest;
use App\Models\Company;
use App\Models\DeviceModel;
use App\Models\GpsDevice;
use App\Models\IngestRejection;
use App\Models\SimCard;
use App\Models\Vehicle;
use App\Services\DeviceAssignmentService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Super Admin: GPS device stock, registration, lending to companies, installing in vehicles.
 * Runs in "platform" context ('super.admin' middleware), so it sees every company's devices.
 */
class DeviceController extends Controller
{
    public function __construct(private DeviceAssignmentService $assignments) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = DeviceStatus::tryFrom((string) $request->query('status'));
        $companyUid = (string) $request->query('company');
        $connection = ConnectionStatus::tryFrom((string) $request->query('connection'));
        $online = now()->subMinutes(config('trackpro.connection.online_minutes', 5));
        $offline = now()->subMinutes(config('trackpro.connection.offline_minutes', 60));

        $devices = GpsDevice::query()
            ->with(['deviceModel', 'simCard', 'company:id,uid,name', 'vehicle' => fn ($q) => $q->withoutGlobalScopes()])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('imei', 'like', "%{$search}%")
                ->orWhereHas('simCard', fn ($s) => $s->where('phone_number', 'like', "%{$search}%"))))
            ->when($status, fn ($q, $s) => $q->where('status', $s->value))
            ->when($companyUid === 'stock', fn ($q) => $q->whereNull('company_id'))
            ->when($companyUid !== '' && $companyUid !== 'stock', fn ($q) => $q->whereHas('company', fn ($c) => $c->where('uid', $companyUid)))
            ->when($connection === ConnectionStatus::Online, fn ($q) => $q->where('last_seen_at', '>=', $online))
            ->when($connection === ConnectionStatus::Delayed, fn ($q) => $q->whereBetween('last_seen_at', [$offline, $online]))
            ->when($connection === ConnectionStatus::Offline, fn ($q) => $q->where('last_seen_at', '<', $offline))
            ->when($connection === ConnectionStatus::Never, fn ($q) => $q->whereNull('last_seen_at'))
            ->orderBy('imei')
            ->paginate(25)
            ->withQueryString();

        $counts = GpsDevice::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.devices.index', [
            'area' => 'admin',
            'devices' => $devices,
            'counts' => $counts,
            'companies' => Company::orderBy('name')->get(['uid', 'name']),
            'filters' => compact('search', 'status', 'companyUid', 'connection'),
        ]);
    }

    public function create(): View
    {
        return view('admin.devices.create', [
            'area' => 'admin',
            'models' => DeviceModel::orderBy('brand')->orderBy('model')->get(),
            'sims' => SimCard::whereDoesntHave('gpsDevice')->where('status', 'active')->orderBy('phone_number')->get(),
            'companies' => Company::orderBy('name')->get(['uid', 'name']),
            'protocols' => app(ProtocolRegistry::class)->all(),
        ]);
    }

    public function store(GpsDeviceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $model = DeviceModel::findOrFail($data['device_model_id']);

        $device = DB::transaction(function () use ($data, $model, $request) {
            $device = new GpsDevice([
                'imei' => $data['imei'],
                'device_model_id' => $model->id,
                'model' => $model->fullName(),
                'protocol' => $model->protocol,
                'is_simulated' => (bool) ($data['is_simulated'] ?? false),
                'firmware' => $data['firmware'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $device->sim_card_id = $data['sim_card_id'] ?? null;
            $device->device_password = $data['device_password'] ?? null;
            $device->status = DeviceStatus::InStock;
            $token = $device->issueIngestToken();
            $device->save();

            Audit::log('device.registered', $device, ['imei' => $device->imei, 'model' => $model->fullName()]);

            if (! empty($data['company'])) {
                $this->assignments->lend($device, Company::where('uid', $data['company'])->firstOrFail(), $request->user()->id);
            }

            session()->flash('device_token', $token);   // shown ONCE on the next page

            return $device;
        });

        return redirect()->route('admin.devices.show', $device->uid)
            ->with('success', "Device {$device->imei} registered. Copy its secret token now – it is shown only once.");
    }

    public function show(string $device): View
    {
        $model = $this->find($device);
        $model->load(['deviceModel', 'simCard', 'company', 'vehicle' => fn ($q) => $q->withoutGlobalScopes()]);

        return view('admin.devices.show', [
            'area' => 'admin',
            'device' => $model,
            'protocol' => app(ProtocolRegistry::class)->get($model->protocol ?? ''),
            'history' => $model->assignments()->with(['company:id,name', 'vehicle', 'assignedBy:id,name'])->orderByDesc('assigned_at')->limit(20)->get(),
            'lastPositions' => DB::table('gps_positions')->where('gps_device_id', $model->id)->orderByDesc('recorded_at')->limit(5)->get(),
            'rejections' => IngestRejection::where('imei', $model->imei)->orderByDesc('received_at')->limit(5)->get(),
            'companies' => Company::orderBy('name')->get(['id', 'uid', 'name']),
            'vehicles' => $model->company_id
                ? Vehicle::withoutGlobalScopes()->whereNull('deleted_at')->where('company_id', $model->company_id)->orderBy('registration_no')->get()
                : collect(),
            'models' => DeviceModel::orderBy('brand')->get(),
            'sims' => SimCard::where(fn ($q) => $q->whereDoesntHave('gpsDevice')->orWhere('id', $model->sim_card_id))->orderBy('phone_number')->get(),
            'token' => session('device_token'),
        ]);
    }

    public function update(GpsDeviceRequest $request, string $device): RedirectResponse
    {
        $model = $this->find($device);
        $data = $request->validated();

        if (isset($data['device_model_id'])) {
            $catalog = DeviceModel::findOrFail($data['device_model_id']);
            $model->device_model_id = $catalog->id;
            $model->model = $catalog->fullName();
            $model->protocol = $catalog->protocol;
        }
        $model->fill(collect($data)->only(['imei', 'is_simulated', 'firmware', 'notes'])->all());
        if (array_key_exists('sim_card_id', $data)) {
            $model->sim_card_id = $data['sim_card_id'];
        }
        if (! empty($data['device_password'])) {
            $model->device_password = $data['device_password'];
        }
        $changes = array_keys($model->getDirty());
        $model->save();
        Audit::log('device.updated', $model, ['fields' => array_values(array_diff($changes, ['device_password']))]);

        return back()->with('success', 'Device details saved.');
    }

    public function lend(Request $request, string $device): RedirectResponse
    {
        $data = $request->validate(['company' => ['required', 'exists:companies,uid']]);
        $model = $this->find($device);
        $company = Company::where('uid', $data['company'])->firstOrFail();

        $this->assignments->lend($model, $company, $request->user()->id);

        return back()->with('success', "Device lent to {$company->name}.");
    }

    public function returnToStock(Request $request, string $device): RedirectResponse
    {
        $this->assignments->returnToStock($this->find($device), $request->user()->id);

        return back()->with('success', 'Device returned to stock.');
    }

    public function install(Request $request, string $device): RedirectResponse
    {
        $model = $this->find($device);
        $data = $request->validate(['vehicle' => ['required', 'string']]);

        $vehicle = Vehicle::withoutGlobalScopes()->whereNull('deleted_at')->where('uid', $data['vehicle'])->firstOrFail();
        $this->assignments->install($model, $vehicle, $request->user()->id);

        return back()->with('success', "Device installed in {$vehicle->registration_no}.");
    }

    public function uninstall(Request $request, string $device): RedirectResponse
    {
        $this->assignments->uninstall($this->find($device), $request->user()->id);

        return back()->with('success', 'Device removed from the vehicle.');
    }

    public function setStatus(Request $request, string $device): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([DeviceStatus::Faulty->value, DeviceStatus::Retired->value, DeviceStatus::InStock->value])]]);
        $model = $this->find($device);
        $status = DeviceStatus::from($data['status']);

        if ($status === DeviceStatus::InStock) {
            $this->assignments->returnToStock($model, $request->user()->id);
        } else {
            $this->assignments->markOutOfService($model, $status, $request->user()->id);
        }

        return back()->with('success', 'Device status: '.$status->label().'.');
    }

    /** New secret token (the old one stops working immediately). */
    public function regenerateToken(string $device): RedirectResponse
    {
        $model = $this->find($device);
        $token = $model->issueIngestToken();
        $model->save();
        Audit::log('device.token_regenerated', $model, ['imei' => $model->imei]);

        return back()->with('device_token', $token)->with('success', 'New token created. The old token no longer works.');
    }

    private function find(string $uid): GpsDevice
    {
        return GpsDevice::where('uid', $uid)->firstOrFail();
    }
}
