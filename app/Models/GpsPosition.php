<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One GPS point. company_id, vehicle_id and gps_device_id are copied in at the
 * moment the point is recorded, so history never moves between companies.
 * Uses a plain number id (the table gets very large), but every lookup still
 * passes through CompanyScope, so guessing another number returns "not found".
 */
class GpsPosition extends Model
{
    use BelongsToCompany, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'gps_device_id', 'vehicle_id', 'recorded_at', 'received_at', 'latitude', 'longitude',
        'speed_kmh', 'heading', 'altitude_m', 'satellites', 'ignition', 'source', 'extra',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'vehicle_id' => 'integer',
            'gps_device_id' => 'integer',
            'recorded_at' => 'datetime',
            'received_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'speed_kmh' => 'float',
            'heading' => 'integer',
            'altitude_m' => 'integer',
            'satellites' => 'integer',
            'ignition' => 'boolean',
            'extra' => 'array',   // anything extra a device sends, e.g. battery level
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function gpsDevice(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class);
    }
}
