<?php

namespace App\Enums;

/**
 * The role of a user. Stored in users.role.
 * super_admin belongs to no company (platform owner); all others belong to exactly one company.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case CompanyAdmin = 'company_admin';
    case Operator = 'operator';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::CompanyAdmin => 'Company Admin',
            self::Operator => 'Operator',
            self::Viewer => 'Viewer',
        };
    }

    /** Roles a company user can have (super_admin is never allowed inside a company). */
    public static function companyRoles(): array
    {
        return [self::CompanyAdmin, self::Operator, self::Viewer];
    }

    /** ['company_admin', 'operator', 'viewer'] – handy for validation rules. */
    public static function companyRoleValues(): array
    {
        return array_map(fn (self $role) => $role->value, self::companyRoles());
    }
}
