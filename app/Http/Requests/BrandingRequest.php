<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Super Admin: Settings → Branding form.
 * Images: PNG, JPG or WEBP only (checked from the file content). SVG is refused because it can
 * contain JavaScript.
 */
class BrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'color' => strtolower(trim((string) $this->input('color'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40'],
            'tagline' => ['nullable', 'string', 'max:140'],
            'color' => ['required', 'regex:/^#[0-9a-f]{6}$/'],
            'support_email' => ['nullable', 'email', 'max:120'],
            'support_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=3000,max_height=3000'],
            'favicon' => ['nullable', 'file', 'image', 'mimes:png', 'max:256', 'dimensions:max_width=512,max_height=512'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'color.regex' => 'Choose a colour like #2f7bff.',
            'logo.mimes' => 'The logo must be a PNG, JPG or WEBP image (SVG is not allowed).',
            'logo.image' => 'The logo must be a PNG, JPG or WEBP image (SVG is not allowed).',
            'logo.max' => 'The logo may be at most 1 MB.',
            'favicon.mimes' => 'The favicon must be a PNG image.',
            'favicon.image' => 'The favicon must be a PNG image.',
            'favicon.max' => 'The favicon may be at most 256 KB.',
            'support_phone.regex' => 'Use only numbers, spaces, +, - and brackets.',
        ];
    }
}
