<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\Vehicle;

/**
 * Who may do what with vehicles. Checked in every vehicle controller action.
 * Every rule checks BOTH the role AND that the vehicle is in the user's own company
 * (a second safety layer on top of CompanyScope).
 */
class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCompanyUser();
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $this->sameCompany($user, $vehicle);
    }

    public function create(User $user): bool
    {
        return $user->isCompanyUser() && $user->hasRole(Role::CompanyAdmin, Role::Operator);
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $this->sameCompany($user, $vehicle) && $user->hasRole(Role::CompanyAdmin, Role::Operator);
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $this->sameCompany($user, $vehicle) && $user->hasRole(Role::CompanyAdmin);
    }

    /** Install/remove a GPS device or change the driver: same people who may edit the vehicle. */
    public function assign(User $user, Vehicle $vehicle): bool
    {
        return $this->update($user, $vehicle);
    }

    private function sameCompany(User $user, Vehicle $vehicle): bool
    {
        return $user->isCompanyUser() && (int) $user->company_id === (int) $vehicle->company_id;
    }
}
