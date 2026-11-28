<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A company's driver. Company-scoped like vehicles. */
class Driver extends Model
{
    use BelongsToCompany, HasFactory, HasUlids, SoftDeletes;

    protected $fillable = ['name', 'phone', 'email', 'license_no', 'license_expiry', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'license_expiry' => 'date',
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

    /** The vehicle this driver is assigned to right now (if any). */
    public function currentVehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class, 'current_driver_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    public function licenseExpiresSoon(): bool
    {
        return $this->license_expiry !== null && $this->license_expiry->lte(now()->addDays(30));
    }
}
