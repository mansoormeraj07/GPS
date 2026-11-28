<?php

namespace App\Services;

use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\Vehicle;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Creating and removing vehicles – shared by the web pages and the API so both follow the same rules. */
class VehicleService
{
    public function __construct(
        private DeviceAssignmentService $devices,
        private DriverAssignmentService $drivers,
    ) {}

    public function create(Company $company, array $data): Vehicle
    {
        if (Vehicle::count() >= $company->max_vehicles) {   // counts only this company's vehicles (company filter)
            throw ValidationException::withMessages([
                'registration_no' => "Your plan allows {$company->max_vehicles} vehicles. Please upgrade to add more.",
            ]);
        }

        // company_id is set automatically from the logged-in user (BelongsToCompany)
        $vehicle = Vehicle::create($data);
        Audit::log('vehicle.created', $vehicle, ['registration_no' => $vehicle->registration_no]);

        return $vehicle;
    }

    /** Soft delete: the GPS device goes back to the company's spare devices, the driver is freed, history stays. */
    public function delete(Vehicle $vehicle, ?int $byUserId = null): void
    {
        DB::transaction(function () use ($vehicle, $byUserId) {
            $device = GpsDevice::where('vehicle_id', $vehicle->id)->first();
            if ($device) {
                $this->devices->uninstall($device, $byUserId);
            }
            if ($vehicle->current_driver_id) {
                $this->drivers->assign($vehicle, null, $byUserId);
            }

            $vehicle->delete();
            Audit::log('vehicle.deleted', $vehicle, ['registration_no' => $vehicle->registration_no]);
        });
    }
}
