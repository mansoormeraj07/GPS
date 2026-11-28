<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Super Admin: add (POST) or edit (PUT) a SIM card. */
class SimCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone_number')) {
            $this->merge(['phone_number' => preg_replace('/[\s\-()]/', '', (string) $this->input('phone_number'))]);
        }
    }

    public function rules(): array
    {
        $sim = $this->route('sim');
        $simId = is_object($sim) ? $sim->id : null;

        return [
            'phone_number' => ['required', 'regex:/^\+?[0-9]{6,15}$/', Rule::unique('sim_cards', 'phone_number')->ignore($simId)],
            'iccid' => ['nullable', 'regex:/^[0-9]{18,22}$/', Rule::unique('sim_cards', 'iccid')->ignore($simId)],
            'provider' => ['nullable', 'string', 'max:64'],
            'apn' => ['nullable', 'string', 'max:100'],
            'apn_username' => ['nullable', 'string', 'max:100'],
            'apn_password' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'suspended', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.regex' => 'Enter the SIM number with country code, digits only, e.g. +971501234567.',
            'iccid.regex' => 'The ICCID is the 18–22 digit number printed on the SIM card.',
        ];
    }
}
