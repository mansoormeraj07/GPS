<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

/** Company Admin: upload or remove the company's own logo. */
class CompanyBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user?->isCompanyUser() && $user->hasRole(Role::CompanyAdmin));
    }

    public function rules(): array
    {
        return [
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.mimes' => 'The logo must be a PNG, JPG or WEBP image (SVG is not allowed).',
            'logo.image' => 'The logo must be a PNG, JPG or WEBP image (SVG is not allowed).',
            'logo.max' => 'The logo may be at most 1 MB.',
        ];
    }
}
