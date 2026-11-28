<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Geofence;
use App\Models\User;

/** Geofences: everyone in the company can see them; Admin/Operator create and edit; only Admin deletes. Always same company. */
class GeofencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCompanyUser();
    }

    public function view(User $user, Geofence $geofence): bool
    {
        return $this->sameCompany($user, $geofence);
    }

    public function create(User $user): bool
    {
        return $user->isCompanyUser() && $user->hasRole(Role::CompanyAdmin, Role::Operator);
    }

    public function update(User $user, Geofence $geofence): bool
    {
        return $this->sameCompany($user, $geofence) && $user->hasRole(Role::CompanyAdmin, Role::Operator);
    }

    public function delete(User $user, Geofence $geofence): bool
    {
        return $this->sameCompany($user, $geofence) && $user->hasRole(Role::CompanyAdmin);
    }

    private function sameCompany(User $user, Geofence $geofence): bool
    {
        return $user->isCompanyUser() && (int) $user->company_id === (int) $geofence->company_id;
    }
}
