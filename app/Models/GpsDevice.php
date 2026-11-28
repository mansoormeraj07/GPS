<?php

namespace App\Models;

use App\Enums\ConnectionStatus;
use App\Enums\DeviceStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A GPS tracker owned by the platform. company_id is set while it is lent to a company
 * (NULL = in stock, visible to the Super Admin only). Company users only ever see their own devices.
 */
class GpsDevice extends Model
{
    use BelongsToCompany, HasFactory, HasUlids;

    /** status, company_id, vehicle_id and the token are changed only through DeviceAssignmentService. */
    protected $fillable = ['imei', 'device_model_id', 'model', 'protocol', 'is_simulated', 'firmware', 'notes'];

    /** Secrets are never included in JSON output. */
    protected $hidden = ['ingest_token_hash', 'device_password'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'vehicle_id' => 'integer',
            'status' => DeviceStatus::class,
            'is_simulated' => 'boolean',
            'last_seen_at' => 'datetime',
            'device_password' => 'encrypted',  // stored encrypted with the APP_KEY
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

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }

    public function simCard(): BelongsTo
    {
        return $this->belongsTo(SimCard::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DeviceAssignment::class);
    }

    public function connectionStatus(): ConnectionStatus
    {
        return ConnectionStatus::fromLastSeen($this->last_seen_at);
    }

    /**
     * Creates a new secret ingest token, stores only its SHA-256 hash, and returns the
     * plain token ONCE so it can be shown to the Super Admin. Call save() afterwards.
     */
    public function issueIngestToken(): string
    {
        $token = 'tpd_'.Str::random(40);
        $this->ingest_token_hash = hash('sha256', $token);

        return $token;
    }

    public function displayName(): string
    {
        return $this->deviceModel?->fullName() ?? ($this->model ?: 'GPS device');
    }
}
