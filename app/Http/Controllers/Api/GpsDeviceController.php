<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GpsDeviceResource;
use App\Models\GpsDevice;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** /api/v1/gps-devices – devices lent to the caller's company (read-only for company users). */
class GpsDeviceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', GpsDevice::class);

        return GpsDeviceResource::collection(GpsDevice::with('vehicle')->orderBy('imei')->paginate(50));
    }

    public function show(string $device): GpsDeviceResource
    {
        $model = GpsDevice::with('vehicle')->where('uid', $device)->firstOrFail();
        Gate::authorize('view', $model);

        return new GpsDeviceResource($model);
    }
}
