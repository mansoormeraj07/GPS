<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A SIM card owned by the platform. Super Admin only; company users never see APN credentials. */
class SimCard extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = ['phone_number', 'iccid', 'provider', 'apn', 'apn_username', 'apn_password', 'status', 'notes'];

    protected $hidden = ['apn_password'];

    protected function casts(): array
    {
        return ['apn_password' => 'encrypted'];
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
        return $this->hasOne(GpsDevice::class)->withoutGlobalScopes();
    }
}
