<?php

namespace App\Models;

use App\Enums\AlertType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A notification for a company: geofence entry/exit, vehicle offline/online, subscription expiry.
 * Company-scoped. source = device (real GPS) | simulated (demo GPS) | system (billing etc.).
 */
class Alert extends Model
{
    use BelongsToCompany, HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'vehicle_id', 'geofence_id', 'type', 'severity', 'title', 'message', 'data', 'source', 'occurred_at', 'read_at', 'read_by',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'type' => AlertType::class,
            'data' => 'array',
            'occurred_at' => 'datetime',
            'read_at' => 'datetime',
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
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function geofence(): BelongsTo
    {
        return $this->belongsTo(Geofence::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isSimulated(): bool
    {
        return $this->source === 'simulated';
    }

    public function severityClasses(): string
    {
        return match ($this->severity) {
            'critical' => 'bg-red-50 text-red-600',
            'warning' => 'bg-amber-50 text-amber-600',
            default => 'bg-brand-50 text-brand-600',
        };
    }
}
