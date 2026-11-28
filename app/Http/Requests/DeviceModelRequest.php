<?php

namespace App\Http\Requests;

use App\Gps\ProtocolRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Super Admin: add a tracker model to the catalogue. */
class DeviceModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:64'],
            'model' => ['required', 'string', 'max:64', Rule::unique('device_models')->where('brand', $this->input('brand'))],
            'protocol' => ['required', Rule::in(array_keys(app(ProtocolRegistry::class)->all()))],
            'report_interval_s' => ['nullable', 'integer', 'min:5', 'max:3600'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
