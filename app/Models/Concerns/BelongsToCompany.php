<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Add  `use BelongsToCompany;`  to every model whose table has a company_id column.
 *
 * It does three things:
 *  1. Adds CompanyScope, so every query only returns the current company's rows.
 *  2. When a company user creates a record, company_id is ALWAYS set to their
 *     own company – whatever was sent in a form or API request.
 *  3. Refuses to move a record to another company while a company user is working.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model) {
            $tenant = app(TenantContext::class);

            if ($tenant->hasCompany()) {
                $model->company_id = $tenant->companyId();

                return;
            }

            // Super Admin, seeders and tests must set company_id themselves.
            if (! $tenant->isPlatform() && ! app()->runningInConsole()) {
                throw new LogicException('Cannot create '.class_basename($model).' without a company context.');
            }
        });

        static::updating(function (Model $model) {
            $tenant = app(TenantContext::class);

            if ($tenant->hasCompany() && $model->isDirty('company_id')) {
                throw new LogicException('A company user cannot move records to another company.');
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
