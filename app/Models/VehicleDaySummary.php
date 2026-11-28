<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/** Cached daily totals of one vehicle (see App\Reports\DaySummaryStore). Company-scoped. */
class VehicleDaySummary extends Model
{
    use BelongsToCompany;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'vehicle_id' => 'integer',
            'day' => 'date',
            'distance_km' => 'float',
            'max_speed_kmh' => 'float',
            'driving_s' => 'integer',
            'idle_s' => 'integer',
            'trips' => 'integer',
            'overspeed_count' => 'integer',
            'overspeed_s' => 'integer',
            'points' => 'integer',
            'speed_limit_kmh' => 'integer',
            'first_move_at' => 'datetime',
            'last_move_at' => 'datetime',
            'is_final' => 'boolean',
            'computed_at' => 'datetime',
        ];
    }
}
