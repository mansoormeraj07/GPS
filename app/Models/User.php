<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Everyone who can log in.
 *  - Super Admin: company_id is NULL, role = super_admin
 *  - Company users: company_id is set, role = company_admin | operator | viewer
 *
 * NOTE: User is NOT filtered automatically by company, because the login screen
 * must find users before any company is known. Every place that lists or edits
 * company users therefore uses  User::inCompany($id)  and a policy check, and
 * the isolation tests check this.
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    /** Fields allowed from forms. company_id and role are NEVER mass-assigned. */
    protected $fillable = ['name', 'email', 'password', 'phone'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',   // passwords are always stored as a bcrypt hash
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function uniqueIds(): array
    {
        return ['uid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeInCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin && $this->company_id === null;
    }

    public function isCompanyUser(): bool
    {
        return $this->company_id !== null && in_array($this->role, Role::companyRoles(), true);
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** May this user sign in right now? (active account, and an active company for company users) */
    public function canSignIn(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->isCompanyUser() && $this->company !== null && $this->company->allowsAccess();
    }

    public function initials(): string
    {
        $words = array_slice(preg_split('/\s+/', trim($this->name)) ?: [], 0, 2);

        return strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), $words))) ?: '?';
    }
}
