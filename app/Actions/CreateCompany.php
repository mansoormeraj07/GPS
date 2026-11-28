<?php

namespace App\Actions;

use App\Enums\CompanyStatus;
use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registers a new client company together with its first Company Admin.
 * Used by the Super Admin web page AND the Super Admin API, so both behave the same.
 * Everything happens in one database transaction: either both are created, or neither.
 */
class CreateCompany
{
    public function handle(array $data): Company
    {
        return DB::transaction(function () use ($data) {
            $company = new Company(Arr::only($data, [
                'name', 'timezone', 'country', 'contact_name', 'contact_email', 'contact_phone', 'max_vehicles', 'max_users',
            ]));
            $company->slug = $this->uniqueSlug($data['name']);
            $company->status = $data['status'] ?? CompanyStatus::Trial->value;
            $company->save();

            $admin = new User([
                'name' => $data['admin_name'],
                'email' => strtolower($data['admin_email']),
                'password' => $data['admin_password'],   // hashed automatically (User casts)
                'phone' => $data['admin_phone'] ?? null,
            ]);
            $admin->company_id = $company->id;            // set explicitly, never from the form
            $admin->role = Role::CompanyAdmin;
            $admin->is_active = true;
            $admin->save();

            Audit::log('company.created', $company, ['name' => $company->name, 'admin_email' => $admin->email], companyId: $company->id);

            return $company;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $i = 2;

        while (Company::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
