<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Driver;
use App\Models\User;

/** Drivers: everyone in the company can see them; Admin/Operator edit; only Admin deletes. Always same company. */
class DriverPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCompanyUser();
    }

    public function view(User $user, Driver $driver): bool
    {
        return $this->sameCompany($user, $driver);
    }

    public function create(User $user): bool
    {
        return $user->isCompanyUser() && $user->hasRole(Role::CompanyAdmin, Role::Operator);
    }

    public function update(User $user, Driver $driver): bool
    {
        return $this->sameCompany($user, $driver) && $user->hasRole(Role::CompanyAdmin, Role::Operator);
    }

    public function delete(User $user, Driver $driver): bool
    {
        return $this->sameCompany($user, $driver) && $user->hasRole(Role::CompanyAdmin);
    }

    private function sameCompany(User $user, Driver $driver): bool
    {
        return $user->isCompanyUser() && (int) $user->company_id === (int) $driver->company_id;
    }
}
