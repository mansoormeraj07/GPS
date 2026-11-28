<?php

namespace App\Http\Requests;

use App\Enums\CompanyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation for creating (POST) and editing (PUT/PATCH) a company. Super Admin only
 * (the route middleware already checks that).
 * When creating, the first Company Admin's details are required too.
 */
class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? 'required' : 'sometimes';

        $rules = [
            'name' => [$required, 'string', 'max:120'],
            'status' => ['sometimes', Rule::enum(CompanyStatus::class)],
            'timezone' => ['sometimes', 'timezone:all'],
            'country' => ['sometimes', 'string', 'size:2', 'alpha'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'max_vehicles' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'max_users' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ];

        if ($creating) {
            $password = ['required', Password::defaults()];
            if (! $this->is('api/*')) {
                $password[] = 'confirmed';   // the web form asks for the password twice
            }

            $rules += [
                'admin_name' => ['required', 'string', 'max:120'],
                'admin_email' => ['required', 'email', 'max:190', 'unique:users,email'],
                'admin_phone' => ['nullable', 'string', 'max:32'],
                'admin_password' => $password,
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return ['admin_name' => 'admin name', 'admin_email' => 'admin email', 'admin_password' => 'admin password'];
    }
}
