<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Assigns drivers to vehicles and keeps the history (vehicle_assignments).
 *  - A vehicle has at most one current driver, and a driver drives at most one vehicle at a time.
 *  - Driver and vehicle must be in the same company.
 *  - Assigning a driver who is on another vehicle moves them (the other vehicle becomes driverless).
 */
class DriverAssignmentService
{
    public function assign(Vehicle $vehicle, ?Driver $driver, ?int $byUserId = null): Vehicle
    {
        if ($driver && (int) $driver->company_id !== (int) $vehicle->company_id) {
            throw ValidationException::withMessages(['driver' => 'The driver and the vehicle must belong to the same company.']);
        }
        if ($driver && $driver->status !== 'active') {
            throw ValidationException::withMessages(['driver' => 'This driver is inactive.']);
        }

        return DB::transaction(function () use ($vehicle, $driver, $byUserId) {
            // Close the vehicle's current assignment
            VehicleAssignment::where('vehicle_id', $vehicle->id)->whereNull('unassigned_at')->update(['unassigned_at' => now()]);

            if ($driver) {
                // Take the driver off any other vehicle first
                $previous = Vehicle::where('current_driver_id', $driver->id)->where('id', '!=', $vehicle->id)->first();
                if ($previous) {
                    VehicleAssignment::where('vehicle_id', $previous->id)->whereNull('unassigned_at')->update(['unassigned_at' => now()]);
                    $previous->current_driver_id = null;
                    $previous->save();
                }

                $assignment = new VehicleAssignment([
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $driver->id,
                    'assigned_at' => now(),
                    'assigned_by' => $byUserId,
                ]);
                $assignment->company_id = $vehicle->company_id;
                $assignment->save();
            }

            $vehicle->current_driver_id = $driver?->id;
            $vehicle->save();

            Audit::log($driver ? 'vehicle.driver_assigned' : 'vehicle.driver_removed', $vehicle, [
                'vehicle' => $vehicle->registration_no,
                'driver' => $driver?->name,
            ], companyId: $vehicle->company_id);

            return $vehicle;
        });
    }
}
