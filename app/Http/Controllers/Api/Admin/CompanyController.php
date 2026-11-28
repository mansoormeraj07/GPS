<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\CreateCompany;
use App\Enums\CompanyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** /api/v1/admin/companies – Super Admin only ('super.admin' middleware). */
class CompanyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $companies = Company::query()
            ->withCount(['users', 'vehicles'])
            ->when(CompanyStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s->value))
            ->orderBy('name')
            ->paginate(50);

        return CompanyResource::collection($companies);
    }

    /** Registers a company and its first Company Admin in one step. */
    public function store(CompanyRequest $request, CreateCompany $createCompany): JsonResponse
    {
        $company = $createCompany->handle($request->validated());

        return (new CompanyResource($company->loadCount(['users', 'vehicles'])))->response()->setStatusCode(201);
    }

    public function show(Company $company): CompanyResource
    {
        return new CompanyResource($company->loadCount(['users', 'vehicles']));
    }

    public function update(CompanyRequest $request, Company $company): CompanyResource
    {
        $company->fill($request->validated());
        $changes = array_keys($company->getDirty());
        $company->save();
        Audit::log('company.updated', $company, ['fields' => $changes], companyId: $company->id);

        return new CompanyResource($company->loadCount(['users', 'vehicles']));
    }

    public function suspend(Company $company): CompanyResource
    {
        $company->update(['status' => CompanyStatus::Suspended]);
        Audit::log('company.suspended', $company, companyId: $company->id);

        return new CompanyResource($company);
    }

    public function activate(Company $company): CompanyResource
    {
        $company->update(['status' => CompanyStatus::Active]);
        Audit::log('company.activated', $company, companyId: $company->id);

        return new CompanyResource($company);
    }
}
