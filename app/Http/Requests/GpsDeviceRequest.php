<?php

namespace App\Http\Requests;

use App\Models\GpsDevice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Super Admin: register (POST) or edit (PUT/PATCH) a GPS device. */
class GpsDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        // Remove spaces and dashes people often type in IMEIs
        if ($this->has('imei')) {
            $this->merge(['imei' => preg_replace('/[\s\-]/', '', (string) $this->input('imei'))]);
        }
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        // Super Admin works in "platform" context, so this finds any device
        $deviceId = $creating ? null : GpsDevice::where('uid', (string) $this->route('device'))->value('id');

        return [
            // Most trackers use their 15-digit IMEI. Phone apps may use another ID (6–20 letters/digits).
            'imei' => [$creating ? 'required' : 'sometimes', 'regex:/^[A-Za-z0-9]{6,20}$/', Rule::unique('gps_devices', 'imei')->ignore($deviceId)],
            'device_model_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:device_models,id'],
            // A SIM card can only be in one device
            'sim_card_id' => ['nullable', 'integer', 'exists:sim_cards,id', Rule::unique('gps_devices', 'sim_card_id')->ignore($deviceId)],
            'is_simulated' => ['sometimes', 'boolean'],
            'firmware' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'device_password' => ['nullable', 'string', 'max:64'],
            // Optional on create: lend straight away to this company (its public id)
            'company' => ['nullable', 'string', 'exists:companies,uid'],
        ];
    }

    public function messages(): array
    {
        return [
            'imei.regex' => 'The IMEI must be 6–20 letters or digits (most trackers: 15 digits).',
            'imei.unique' => 'A device with this IMEI is already registered.',
            'sim_card_id.unique' => 'This SIM card is already in another device.',
        ];
    }
}
