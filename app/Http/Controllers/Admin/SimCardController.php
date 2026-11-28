<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimCardRequest;
use App\Models\SimCard;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Super Admin: SIM cards used in GPS devices. */
class SimCardController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $sims = SimCard::query()
            ->with(['gpsDevice' => fn ($q) => $q->withoutGlobalScopes()->with('company:id,name')])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('phone_number', 'like', "%{$search}%")
                ->orWhere('iccid', 'like', "%{$search}%")))
            ->orderBy('phone_number')
            ->paginate(25)
            ->withQueryString();

        return view('admin.sims.index', ['area' => 'admin', 'sims' => $sims, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.sims.form', ['area' => 'admin', 'sim' => new SimCard(['status' => 'active'])]);
    }

    public function store(SimCardRequest $request): RedirectResponse
    {
        $sim = SimCard::create($request->validated());
        Audit::log('sim.created', $sim, ['phone_number' => $sim->phone_number]);

        return redirect()->route('admin.sims')->with('success', "SIM {$sim->phone_number} added.");
    }

    public function edit(SimCard $sim): View
    {
        return view('admin.sims.form', ['area' => 'admin', 'sim' => $sim]);
    }

    public function update(SimCardRequest $request, SimCard $sim): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['apn_password'])) {
            unset($data['apn_password']);   // empty field = keep the current password
        }
        $sim->update($data);
        Audit::log('sim.updated', $sim, ['phone_number' => $sim->phone_number]);

        return redirect()->route('admin.sims')->with('success', 'SIM card saved.');
    }
}
