<?php

namespace App\Http\Controllers\Admin;

use App\Gps\ProtocolRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeviceModelRequest;
use App\Models\DeviceModel;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Super Admin: catalogue of supported tracker brands/models and their protocols. */
class DeviceModelController extends Controller
{
    public function index(ProtocolRegistry $registry): View
    {
        return view('admin.device-models.index', [
            'area' => 'admin',
            'models' => DeviceModel::withCount(['devices' => fn ($q) => $q->withoutGlobalScopes()])->orderBy('brand')->orderBy('model')->get(),
            'protocols' => $registry->all(),
        ]);
    }

    public function store(DeviceModelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['report_interval_s'] = $data['report_interval_s'] ?? 30;
        $model = DeviceModel::create($data);
        Audit::log('device_model.created', $model, ['name' => $model->fullName(), 'protocol' => $model->protocol]);

        return back()->with('success', "{$model->fullName()} added to the catalogue.");
    }
}
