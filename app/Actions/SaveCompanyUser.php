<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a user INSIDE one company.
 * The company always comes from the logged-in Company Admin (never from the form),
 * and the role can only be a company role (never super_admin).
 */
class SaveCompanyUser
{
    public function create(Company $company, array $data): User
    {
        $activeUsers = User::inCompany($company->id)->where('is_active', true)->count();
        if ($activeUsers >= $company->max_users) {
            throw ValidationException::withMessages([
                'email' => "Your plan allows {$company->max_users} active users. Deactivate a user or upgrade your plan.",
            ]);
        }

        $user = new User([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);
        $user->company_id = $company->id;
        $user->role = Role::from($data['role']);
        $user->is_active = true;
        $user->save();

        Audit::log('user.created', $user, ['email' => $user->email, 'role' => $user->role->value], companyId: $company->id);

        return $user;
    }

    public function update(User $actor, User $user, array $data): User
    {
        // A Company Admin cannot remove their own admin rights or disable themselves.
        if ($actor->id === $user->id) {
            if (isset($data['role']) && $data['role'] !== Role::CompanyAdmin->value) {
                throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
            }
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                throw ValidationException::withMessages(['is_active' => 'You cannot deactivate your own account.']);
            }
        }

        $user->fill(array_filter([
            'name' => $data['name'] ?? null,
            'email' => isset($data['email']) ? strtolower($data['email']) : null,
            'phone' => $data['phone'] ?? null,
        ], fn ($v) => $v !== null));

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        if (isset($data['role'])) {
            $user->role = Role::from($data['role']);
        }
        if (array_key_exists('is_active', $data)) {
            $user->is_active = (bool) $data['is_active'];
        }

        $changes = array_keys($user->getDirty());
        $user->save();

        Audit::log('user.updated', $user, ['fields' => array_values(array_diff($changes, ['password', 'remember_token']))], companyId: $user->company_id);

        return $user;
    }
}
