<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Vehicle;
use App\Tracking\LiveFleet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Super Admin: live map of every company's vehicles, with a company filter. */
class LiveMapController extends Controller
{
    public function page(): View
    {
        return view('admin.tracking.live', [
            'area' => 'admin',
            'companies' => Company::orderBy('name')->get(['uid', 'name']),
            'dataUrl' => route('admin.live.data'),
            'refreshSeconds' => config('trackpro.tracking.refresh_seconds', 10),
        ]);
    }

    public function data(Request $request, LiveFleet $fleet): JsonResponse
    {
        $companyUid = (string) $request->query('company');

        $vehicles = Vehicle::query()   // platform context: all companies
            ->when($companyUid !== '', fn ($q) => $q->whereHas('company', fn ($c) => $c->where('uid', $companyUid)));

        return response()->json($fleet->build($vehicles, withCompany: true) + [
            'generated_at' => now()->toIso8601String(),
            'server_ts' => now()->getTimestamp(),
        ]);
    }
}
