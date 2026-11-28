<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Company users: read-only view of their own company's subscription. Changes are made by the Super Admin. */
class SubscriptionController extends Controller
{
    public function show(Request $request): View
    {
        $company = $request->user()->company;

        return view('client.subscription.show', [
            'area' => 'client',
            'company' => $company,
            'current' => Subscription::with('plan')->where('status', 'active')->orderByDesc('ends_on')->first(),
            'history' => Subscription::with('plan')->orderByDesc('starts_on')->orderByDesc('id')->limit(10)->get(),
            'vehicleCount' => Vehicle::count(),
            'userCount' => User::inCompany($company->id)->count(),
        ]);
    }
}
