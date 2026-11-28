<?php

namespace App\Http\Requests;

use App\Models\Driver;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add (POST) / edit (PUT/PATCH) a driver of MY company.
 * When editing, a driver of another company answers 404 before anything else.
 */
class DriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->isMethod('post') && $this->driverId() === null) {
            abort(404);
        }

        return true;
    }

    private function driverId(): ?int
    {
        return Driver::where('uid', (string) $this->route('driver'))->value('id');   // company-filtered automatically
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:190'],
            'license_no' => [
                'nullable', 'string', 'max:50',
                Rule::unique('drivers', 'license_no')
                    ->where('company_id', app(TenantContext::class)->companyId())
                    ->ignore($creating ? null : $this->driverId()),
            ],
            'license_expiry' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
