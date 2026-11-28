<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation for a Company Admin creating (POST) or editing (PUT/PATCH) a user of their company.
 * Permission checks happen in the controller (UserPolicy).
 */
class CompanyUserRequest extends FormRequest
{
    /**
     * When editing, the user must exist in MY company. If not, answer 404 straight away
     * (before validation), so nothing about other companies' users is revealed.
     */
    public function authorize(): bool
    {
        if (! $this->isMethod('post') && $this->targetId() === null) {
            abort(404);
        }

        return true;
    }

    private function targetId(): ?int
    {
        return User::inCompany((int) app(TenantContext::class)->companyId())
            ->where('uid', (string) $this->route('user'))
            ->value('id');
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $targetId = $creating ? null : $this->targetId();

        $password = [$creating ? 'required' : 'nullable', Password::defaults()];
        if (! $this->is('api/*')) {   // the web form asks for the password twice
            $password[] = 'confirmed';
        }

        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:120'],
            'email' => [$creating ? 'required' : 'sometimes', 'email', 'max:190', Rule::unique('users', 'email')->ignore($targetId)],
            'phone' => ['nullable', 'string', 'max:32'],
            // Only company roles. Sending "super_admin" is rejected here.
            'role' => [$creating ? 'required' : 'sometimes', Rule::in(Role::companyRoleValues())],
            'is_active' => ['sometimes', 'boolean'],
            'password' => $password,
        ];
    }
}
