<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CreateCompany;
use App\Enums\CompanyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Super Admin: register and manage client companies.
 * Protected by the 'super.admin' middleware in routes/web.php.
 */
class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = $request->query('status');

        $companies = Company::query()
            ->withCount(['users', 'vehicles'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('contact_email', 'like', "%{$search}%")))
            ->when(CompanyStatus::tryFrom((string) $status), fn ($q, $s) => $q->where('status', $s->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.companies.index', [
            'area' => 'admin',
            'companies' => $companies,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.companies.create', ['area' => 'admin']);
    }

    public function store(CompanyRequest $request, CreateCompany $createCompany): RedirectResponse
    {
        $company = $createCompany->handle($request->validated());

        return redirect()->route('admin.companies.edit', $company)
            ->with('success', "Company \"{$company->name}\" created. Its admin can now log in.");
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.edit', [
            'area' => 'admin',
            'company' => $company,
            'users' => User::inCompany($company->id)->orderBy('name')->get(),
            'vehicleCount' => $company->vehicles()->count(),
        ]);
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $company->fill($request->validated());
        $changes = array_keys($company->getDirty());
        $company->save();

        Audit::log('company.updated', $company, ['fields' => $changes], companyId: $company->id);

        return back()->with('success', 'Company details saved.');
    }

    /** Suspend: users can no longer log in (GPS data keeps being stored). */
    public function suspend(Company $company): RedirectResponse
    {
        $company->update(['status' => CompanyStatus::Suspended]);
        Audit::log('company.suspended', $company, companyId: $company->id);

        return back()->with('success', "{$company->name} is suspended. Its users can no longer log in.");
    }

    public function activate(Company $company): RedirectResponse
    {
        $company->update(['status' => CompanyStatus::Active]);
        Audit::log('company.activated', $company, companyId: $company->id);

        return back()->with('success', "{$company->name} is active again.");
    }
}
