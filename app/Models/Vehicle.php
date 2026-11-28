<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A company's vehicle. Company-scoped: users only ever see their own company's vehicles. */
class Vehicle extends Model
{
    use BelongsToCompany, HasFactory, HasUlids, SoftDeletes;

    /** company_id is deliberately NOT here – it is set by BelongsToCompany. */
    protected $fillable = [
        'registration_no', 'name', 'make', 'model', 'year', 'type', 'status', 'speed_limit_kmh',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'year' => 'integer',
            'speed_limit_kmh' => 'integer',
        ];
    }

    public function uniqueIds(): array
    {
        return ['uid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    public function gpsDevice(): HasOne
    {
        return $this->hasOne(GpsDevice::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(GpsPosition::class);
    }

    /** Newest GPS point (one row per vehicle, kept up to date by the ingestor). */
    public function latestPosition(): HasOne
    {
        return $this->hasOne(VehicleLatestPosition::class, 'vehicle_id');
    }

    /** The driver assigned right now (if any). */
    public function currentDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'current_driver_id');
    }

    /** Driver history. */
    public function driverAssignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class);
    }
}
