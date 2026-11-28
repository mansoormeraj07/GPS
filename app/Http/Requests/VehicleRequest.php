<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating (POST) / editing (PUT/PATCH) a vehicle.
 * Note: there is no company_id field. If someone sends one anyway, it is ignored –
 * the vehicle always goes to the logged-in user's company.
 */
class VehicleRequest extends FormRequest
{
    /** When editing, the vehicle must exist in MY company; otherwise 404 before validation. */
    public function authorize(): bool
    {
        if (! $this->isMethod('post') && $this->vehicleId() === null) {
            abort(404);
        }

        return true;
    }

    /** Vehicle queries are automatically limited to the caller's company (BelongsToCompany). */
    private function vehicleId(): ?int
    {
        return Vehicle::where('uid', (string) $this->route('vehicle'))->value('id');
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $companyId = app(TenantContext::class)->companyId();
        $vehicleId = $creating ? null : $this->vehicleId();

        return [
            'registration_no' => [
                $creating ? 'required' : 'sometimes', 'string', 'max:32',
                // Unique inside THIS company only
                Rule::unique('vehicles', 'registration_no')
                    ->where('company_id', $companyId)
                    ->ignore($vehicleId),
            ],
            'name' => ['nullable', 'string', 'max:120'],
            'make' => ['nullable', 'string', 'max:64'],
            'model' => ['nullable', 'string', 'max:64'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(now()->year + 1)],
            'type' => ['sometimes', Rule::in(['car', 'van', 'truck', 'bus', 'bike', 'other'])],
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'maintenance'])],
            'speed_limit_kmh' => ['nullable', 'integer', 'min:10', 'max:250'],
        ];
    }
}
