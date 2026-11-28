<?php

namespace App\Models;

use App\Gps\ProtocolRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catalogue of tracker models the platform supports, e.g. "Teltonika FMB920 → protocol teltonika".
 * Platform data: managed by the Super Admin only.
 */
class DeviceModel extends Model
{
    use HasFactory;

    protected $fillable = ['brand', 'model', 'protocol', 'report_interval_s', 'notes'];

    protected function casts(): array
    {
        return ['report_interval_s' => 'integer'];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(GpsDevice::class);
    }

    public function fullName(): string
    {
        return "{$this->brand} {$this->model}";
    }

    /** The protocol definition from config/gps_protocols.php */
    public function protocolInfo(): array
    {
        return app(ProtocolRegistry::class)->get($this->protocol);
    }
}
