<?php

namespace App\Http\Requests;

use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Super Admin: give a company a plan (POST) or change a subscription (PUT).
 * Empty limits / price = take them from the plan.
 */
class SubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'plan' => [$creating ? 'required' : 'prohibited', 'string', Rule::exists('plans', 'uid')->where('is_active', true)],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly', 'custom'])],
            'starts_on' => [$creating ? 'required' : 'sometimes', 'date_format:Y-m-d'],
            'ends_on' => [
                Rule::requiredIf(fn () => $this->input('billing_cycle') === 'custom' || ! $creating),
                'nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on',
            ],
            'vehicle_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'user_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan.exists' => 'Choose an active plan.',
            'ends_on.required' => 'Choose the last day of the subscription.',
        ];
    }

    public function plan(): ?Plan
    {
        return $this->filled('plan') ? Plan::where('uid', $this->input('plan'))->first() : null;
    }

    /** Validated values without empty optional fields (so the plan's values are used). */
    public function values(): array
    {
        return array_filter($this->safe()->except('plan'), fn ($v) => $v !== null && $v !== '');
    }
}
