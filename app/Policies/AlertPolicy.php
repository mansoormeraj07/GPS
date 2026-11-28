<?php

namespace App\Policies;

use App\Models\Alert;
use App\Models\User;

/** Alerts: every user of the company can see them and mark them as read. Always same company. */
class AlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCompanyUser();
    }

    public function view(User $user, Alert $alert): bool
    {
        return $user->isCompanyUser() && (int) $user->company_id === (int) $alert->company_id;
    }

    public function update(User $user, Alert $alert): bool
    {
        return $this->view($user, $alert);
    }
}
