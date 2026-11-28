<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Added automatically to every query on a company-owned model
 * (any model that uses the BelongsToCompany trait).
 *
 *   Company user  -> WHERE company_id = <their company>
 *   Super Admin   -> no filter (platform view)
 *   No context    -> WHERE 1 = 0  (returns nothing: fail closed)
 */
class CompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = app(TenantContext::class);

        if ($tenant->isPlatform()) {
            return;
        }

        if ($tenant->hasCompany()) {
            $builder->where($model->qualifyColumn('company_id'), $tenant->companyId());

            return;
        }

        $builder->whereRaw('1 = 0');
    }
}
