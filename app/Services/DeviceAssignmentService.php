<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Models\Company;
use App\Models\DeviceAssignment;
use App\Models\GpsDevice;
use App\Models\Vehicle;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every change to "who has this GPS device" goes through here, so the rules are in ONE place:
 *
 *   in stock ──lend──▶ lent to company ──install──▶ installed in vehicle
 *       ▲                    │  ▲                         │
 *       └──return to stock───┘  └────────uninstall────────┘
 *
 *  - A device can only be installed in a vehicle of the SAME company it is lent to.
 *  - A vehicle has at most one device; installing a new one uninstalls the old one.
 *  - Every step closes the open history row and opens a new one (device_assignments).
 */
class DeviceAssignmentService
{
    /** Super Admin: lend a device from stock to a company. */
    public function lend(GpsDevice $device, Company $company, ?int $byUserId = null): GpsDevice
    {
        if ($device->company_id !== null) {
            throw ValidationException::withMessages(['company' => 'This device is already lent to a company. Return it to stock first.']);
        }
        $this->ensureUsable($device);

        return DB::transaction(function () use ($device, $company, $byUserId) {
            $device->company_id = $company->id;
            $device->vehicle_id = null;
            $device->status = DeviceStatus::Assigned;
            $device->save();

            $this->openHistory($device, $company->id, null, $byUserId, 'Lent to company');
            Audit::log('device.lent', $device, ['imei' => $device->imei, 'company' => $company->name], companyId: $company->id);

            return $device;
        });
    }

    /** Super Admin: take a device back from a company (also removes it from its vehicle). */
    public function returnToStock(GpsDevice $device, ?int $byUserId = null): GpsDevice
    {
        return DB::transaction(function () use ($device, $byUserId) {
            $companyId = $device->company_id;
            $this->closeHistory($device);

            $device->company_id = null;
            $device->vehicle_id = null;
            $device->status = DeviceStatus::InStock;
            $device->save();

            Audit::log('device.returned', $device, ['imei' => $device->imei], companyId: $companyId);

            return $device;
        });
    }

    /** Super Admin or Company Admin / Operator: fit a lent device into one of the company's vehicles. */
    public function install(GpsDevice $device, Vehicle $vehicle, ?int $byUserId = null): GpsDevice
    {
        if ($device->company_id === null || (int) $device->company_id !== (int) $vehicle->company_id) {
            throw ValidationException::withMessages(['device' => 'The device and the vehicle must belong to the same company.']);
        }
        $this->ensureUsable($device);

        return DB::transaction(function () use ($device, $vehicle, $byUserId) {
            // Take out whatever device is in this vehicle now
            $current = GpsDevice::withoutGlobalScopes()->where('vehicle_id', $vehicle->id)->where('id', '!=', $device->id)->first();
            if ($current) {
                $this->uninstall($current, $byUserId);
            }

            $this->closeHistory($device);
            $device->vehicle_id = $vehicle->id;
            $device->status = DeviceStatus::Installed;
            $device->save();

            $this->openHistory($device, $device->company_id, $vehicle->id, $byUserId, 'Installed in '.$vehicle->registration_no);
            Audit::log('device.installed', $device, ['imei' => $device->imei, 'vehicle' => $vehicle->registration_no], companyId: $device->company_id);

            return $device;
        });
    }

    /** Remove a device from its vehicle; it stays lent to the company. */
    public function uninstall(GpsDevice $device, ?int $byUserId = null): GpsDevice
    {
        if ($device->vehicle_id === null) {
            return $device;
        }

        return DB::transaction(function () use ($device, $byUserId) {
            $this->closeHistory($device);
            $device->vehicle_id = null;
            $device->status = DeviceStatus::Assigned;
            $device->save();

            $this->openHistory($device, $device->company_id, null, $byUserId, 'Removed from vehicle');
            Audit::log('device.uninstalled', $device, ['imei' => $device->imei], companyId: $device->company_id);

            return $device;
        });
    }

    /** Super Admin: mark a device faulty or retired (removes it from vehicle and company). */
    public function markOutOfService(GpsDevice $device, DeviceStatus $status, ?int $byUserId = null): GpsDevice
    {
        return DB::transaction(function () use ($device, $status, $byUserId) {
            if ($device->company_id !== null) {
                $this->returnToStock($device, $byUserId);
            }
            $device->status = $status;
            $device->save();
            Audit::log('device.'.$status->value, $device, ['imei' => $device->imei]);

            return $device;
        });
    }

    private function ensureUsable(GpsDevice $device): void
    {
        if (in_array($device->status, [DeviceStatus::Faulty, DeviceStatus::Retired], true)) {
            throw ValidationException::withMessages(['device' => 'This device is marked '.$device->status->label().'.']);
        }
    }

    private function openHistory(GpsDevice $device, int $companyId, ?int $vehicleId, ?int $byUserId, string $note): void
    {
        DeviceAssignment::create([
            'gps_device_id' => $device->id,
            'company_id' => $companyId,
            'vehicle_id' => $vehicleId,
            'assigned_at' => now(),
            'assigned_by' => $byUserId,
            'note' => $note,
        ]);
    }

    private function closeHistory(GpsDevice $device): void
    {
        DeviceAssignment::where('gps_device_id', $device->id)->whereNull('unassigned_at')->update(['unassigned_at' => now()]);
    }
}
