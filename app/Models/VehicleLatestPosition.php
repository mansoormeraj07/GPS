<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The newest GPS point of each vehicle (one row per vehicle). Company-scoped. */
class VehicleLatestPosition extends Model
{
    use BelongsToCompany;

    protected $primaryKey = 'vehicle_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'recorded_at' => 'datetime',
            'received_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'speed_kmh' => 'float',
            'heading' => 'integer',
            'ignition' => 'boolean',
            'satellites' => 'integer',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
