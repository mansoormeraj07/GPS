<?php

namespace App\Alerts;

use App\Enums\AlertType;
use App\Models\Alert;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;

/**
 * The ONE place where alerts are created (geofences, offline monitor, billing).
 * Runs as "platform" so it can write an alert for any company; company_id always
 * comes from the vehicle / geofence / subscription that caused the alert.
 */
class AlertService
{
    public function __construct(private TenantContext $tenant) {}

    /**
     * @param  string  $source  'device' (real GPS), 'simulated' (demo GPS) or 'system'
     */
    public function raise(
        int $companyId,
        AlertType $type,
        string $title,
        ?string $message = null,
        string $source = 'system',
        string $severity = 'info',
        ?int $vehicleId = null,
        ?int $geofenceId = null,
        array $data = [],
        ?Carbon $occurredAt = null,
    ): Alert {
        if (! in_array($source, ['device', 'simulated', 'system'], true)) {
            $source = 'simulated';   // unknown = never pretend it is real GPS
        }

        return $this->tenant->runAsPlatform(function () use ($companyId, $type, $title, $message, $source, $severity, $vehicleId, $geofenceId, $data, $occurredAt) {
            $alert = new Alert([
                'vehicle_id' => $vehicleId,
                'geofence_id' => $geofenceId,
                'type' => $type,
                'severity' => $severity,
                'title' => mb_substr($title, 0, 190),
                'message' => $message !== null ? mb_substr($message, 0, 1000) : null,
                'data' => $data ?: null,
                'source' => $source,
                'occurred_at' => $occurredAt ?? now(),
            ]);
            $alert->company_id = $companyId;
            $alert->save();

            return $alert;
        });
    }
}
