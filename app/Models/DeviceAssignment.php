<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * History: one row per period a device was lent to a company (and, if vehicle_id is set, installed in a vehicle).
 * Platform data (not filtered automatically): company screens always add ->where('company_id', ...).
 */
class DeviceAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = ['gps_device_id', 'company_id', 'vehicle_id', 'assigned_at', 'unassigned_at', 'assigned_by', 'note'];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class, 'gps_device_id')->withoutGlobalScopes();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withoutGlobalScopes();
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
