<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Tracking\Geo;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An area drawn by a company: a circle (center + radius) or a polygon (list of corners).
 * Applies to all vehicles of the company. Company-scoped.
 */
class Geofence extends Model
{
    use BelongsToCompany, HasFactory, HasUlids;

    protected $fillable = [
        'name', 'type', 'center_lat', 'center_lng', 'radius_m', 'polygon', 'color',
        'alert_on_enter', 'alert_on_exit', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_m' => 'integer',
            'polygon' => 'array',
            'min_lat' => 'float',
            'max_lat' => 'float',
            'min_lng' => 'float',
            'max_lng' => 'float',
            'alert_on_enter' => 'boolean',
            'alert_on_exit' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep the bounding box in step with the shape
        static::saving(function (Geofence $g) {
            $box = $g->computeBounds();
            $g->min_lat = $box[0];
            $g->max_lat = $box[1];
            $g->min_lng = $box[2];
            $g->max_lng = $box[3];
        });

        // The monitor keeps geofences in memory for a few seconds: forget them after a change
        static::saved(fn () => app(\App\Alerts\GeofenceMonitor::class)->flush());
        static::deleted(fn () => app(\App\Alerts\GeofenceMonitor::class)->flush());
    }

    public function uniqueIds(): array
    {
        return ['uid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    /** @return array{0: float, 1: float, 2: float, 3: float} min_lat, max_lat, min_lng, max_lng */
    public function computeBounds(): array
    {
        if ($this->type === 'circle') {
            $dLat = $this->radius_m / 111320;
            $dLng = $this->radius_m / (111320 * max(0.01, cos(deg2rad($this->center_lat))));

            return [$this->center_lat - $dLat, $this->center_lat + $dLat, $this->center_lng - $dLng, $this->center_lng + $dLng];
        }

        $lats = array_map(fn ($p) => (float) $p[0], $this->polygon ?? []);
        $lngs = array_map(fn ($p) => (float) $p[1], $this->polygon ?? []);

        return $lats ? [min($lats), max($lats), min($lngs), max($lngs)] : [0, 0, 0, 0];
    }

    public function contains(float $lat, float $lng): bool
    {
        if ($lat < $this->min_lat || $lat > $this->max_lat || $lng < $this->min_lng || $lng > $this->max_lng) {
            return false;
        }

        return $this->type === 'circle'
            ? Geo::insideCircle($lat, $lng, $this->center_lat, $this->center_lng, $this->radius_m)
            : Geo::insidePolygon($lat, $lng, $this->polygon ?? []);
    }

    /** Size in words, for lists. */
    public function sizeLabel(): string
    {
        if ($this->type === 'circle') {
            return $this->radius_m >= 1000 ? round($this->radius_m / 1000, 1).' km radius' : $this->radius_m.' m radius';
        }

        return count($this->polygon ?? []).' corners';
    }

    /** Shape for the map (JavaScript). */
    public function toMapArray(): array
    {
        return [
            'id' => $this->uid,
            'name' => $this->name,
            'type' => $this->type,
            'color' => $this->color,
            'center' => $this->type === 'circle' ? [$this->center_lat, $this->center_lng] : null,
            'radius' => $this->radius_m,
            'polygon' => $this->type === 'polygon' ? $this->polygon : null,
            'active' => $this->is_active,
        ];
    }
}
