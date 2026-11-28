<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/**
 * Company user management (by a Company Admin).
 * The Super Admin manages users through the /admin area, which has its own middleware.
 */
class UserPolicy
{
    /** Only Company Admins can see and manage their company's users. */
    public function viewAny(User $actor): bool
    {
        return $actor->isCompanyUser() && $actor->hasRole(Role::CompanyAdmin);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $this->sameCompany($actor, $target);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $this->sameCompany($actor, $target) && ! $target->isSuperAdmin();
    }

    /** Deactivate. You cannot deactivate yourself (so a company never locks itself out). */
    public function delete(User $actor, User $target): bool
    {
        return $this->update($actor, $target) && $actor->id !== $target->id;
    }

    private function sameCompany(User $actor, User $target): bool
    {
        return $target->company_id !== null && (int) $actor->company_id === (int) $target->company_id;
    }
}
