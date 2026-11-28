<?php

namespace App\Policies;

use App\Models\GpsPosition;
use App\Models\User;

/** Any user of the company may read its GPS history; nobody edits GPS points by hand. */
class GpsPositionPolicy
{
    public function view(User $user, GpsPosition $position): bool
    {
        return $user->isCompanyUser() && (int) $user->company_id === (int) $position->company_id;
    }
}
