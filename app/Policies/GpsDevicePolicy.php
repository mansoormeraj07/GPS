<?php

namespace App\Policies;

use App\Models\GpsDevice;
use App\Models\User;

/** Company users may see devices lent to their company. Adding/assigning devices is Super Admin only (Phase 4). */
class GpsDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCompanyUser();
    }

    public function view(User $user, GpsDevice $device): bool
    {
        return $user->isCompanyUser() && $device->company_id !== null && (int) $user->company_id === (int) $device->company_id;
    }
}
