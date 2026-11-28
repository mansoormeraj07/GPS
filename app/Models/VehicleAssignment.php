<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** History: which driver drove which vehicle, from when to when. Company-scoped. */
class VehicleAssignment extends Model
{
    use BelongsToCompany;

    public $timestamps = false;

    protected $fillable = ['vehicle_id', 'driver_id', 'assigned_at', 'unassigned_at', 'assigned_by'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
