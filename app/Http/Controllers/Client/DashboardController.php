<?php

namespace App\Http\Controllers\Client;

use App\Dashboard\DashboardData;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Company dashboard: REAL numbers for the logged-in user's company only.
 * Every vehicle / alert query is limited to that company automatically (BelongsToCompany).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardData $data): View
    {
        $user = $request->user();

        return view('client.dashboard', [
            'area' => 'client',
            'company' => [
                'name' => $user->company->name,
                'plan' => $user->company->status->label(),
                'user' => $user->name,
                'role' => $user->role->label(),
            ],
            'liveDataUrl' => route('client.live.data'),
        ] + $data->company($user->company));
    }
}
