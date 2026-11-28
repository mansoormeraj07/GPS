<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\DeviceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\GpsDeviceRequest;
use App\Models\Company;
use App\Models\DeviceModel;
use App\Models\GpsDevice;
use App\Services\DeviceAssignmentService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * /api/v1/admin/devices – Super Admin device registration (e.g. bulk import from a spreadsheet tool).
 * The secret ingest token is returned ONCE, in the "create" response.
 */
class DeviceController extends Controller
{
    public function __construct(private DeviceAssignmentService $assignments) {}

    public function index(Request $request): JsonResponse
    {
        $devices = GpsDevice::with(['company:id,uid,name', 'deviceModel'])
            ->when(DeviceStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s->value))
            ->orderBy('imei')
            ->paginate(100);

        return response()->json([
            'data' => $devices->getCollection()->map(fn (GpsDevice $d) => $this->present($d)),
            'meta' => ['current_page' => $devices->currentPage(), 'last_page' => $devices->lastPage(), 'total' => $devices->total()],
        ]);
    }

    public function store(GpsDeviceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $model = DeviceModel::findOrFail($data['device_model_id']);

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
        $device->status = DeviceStatus::InStock;
        $token = $device->issueIngestToken();
        $device->save();
        Audit::log('device.registered', $device, ['imei' => $device->imei]);

        if (! empty($data['company'])) {
            $this->assignments->lend($device, Company::where('uid', $data['company'])->firstOrFail(), $request->user()->id);
        }

        return response()->json(['data' => $this->present($device->fresh(['company', 'deviceModel'])), 'ingest_token' => $token], 201);
    }

    public function show(string $device): JsonResponse
    {
        return response()->json(['data' => $this->present($this->find($device)->load(['company', 'deviceModel']))]);
    }

    public function lend(Request $request, string $device): JsonResponse
    {
        $data = $request->validate(['company_id' => ['required', 'exists:companies,uid']]);
        $model = $this->assignments->lend($this->find($device), Company::where('uid', $data['company_id'])->firstOrFail(), $request->user()->id);

        return response()->json(['data' => $this->present($model->fresh(['company', 'deviceModel']))]);
    }

    public function returnToStock(Request $request, string $device): JsonResponse
    {
        $model = $this->assignments->returnToStock($this->find($device), $request->user()->id);

        return response()->json(['data' => $this->present($model->fresh(['company', 'deviceModel']))]);
    }

    private function find(string $uid): GpsDevice
    {
        return GpsDevice::where('uid', $uid)->firstOrFail();
    }

    private function present(GpsDevice $d): array
    {
        return [
            'id' => $d->uid,
            'imei' => $d->imei,
            'model' => $d->deviceModel?->fullName() ?? $d->model,
            'protocol' => $d->protocol,
            'status' => $d->status?->value,
            'is_simulated' => $d->is_simulated,
            'company' => $d->company ? ['id' => $d->company->uid, 'name' => $d->company->name] : null,
            'connection' => $d->connectionStatus()->value,
            'last_seen_at' => $d->last_seen_at?->toIso8601String(),
        ];
    }
}
