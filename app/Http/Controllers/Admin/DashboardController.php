<?php

namespace App\Http\Controllers\Admin;

use App\Dashboard\DashboardData;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Super Admin dashboard: REAL platform-wide numbers (all companies).
 * The super.admin middleware sets the platform context, so nothing is filtered.
 * Numbers come from App\Dashboard\DashboardData (cached for 2 minutes).
 */
class DashboardController extends Controller
{
    public function __invoke(DashboardData $data): View
    {
        return view('admin.dashboard', ['area' => 'admin'] + $data->platform());
    }
}
