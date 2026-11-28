<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Super Admin: add / edit a subscription plan. (Route is protected by super.admin.) */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtolower(trim((string) $this->input('code'))),
            'currency' => strtoupper(trim((string) ($this->input('currency') ?: 'AED'))),
            'is_trial' => $this->boolean('is_trial'),
            'is_active' => $this->boolean('is_active'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ]);
    }

    public function rules(): array
    {
        $plan = $this->route('plan');

        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/', Rule::unique('plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'price_yearly' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'max_vehicles' => ['required', 'integer', 'min:1', 'max:100000'],
            'max_users' => ['required', 'integer', 'min:1', 'max:10000'],
            'history_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_trial' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Use only small letters, numbers, - and _ (for example: business).'];
    }
}
