<?php

namespace Tests\Unit;

use App\Tracking\Geo;
use PHPUnit\Framework\TestCase;

/** Circle and polygon checks used by geofences. Run with: php artisan test --filter=GeoTest */
class GeoTest extends TestCase
{
    public function test_circle(): void
    {
        $this->assertTrue(Geo::insideCircle(25.2050, 55.2710, 25.2048, 55.2708, 100));
        $this->assertFalse(Geo::insideCircle(25.2148, 55.2708, 25.2048, 55.2708, 500));   // ~1.1 km away
    }

    public function test_polygon_including_concave_shape(): void
    {
        $square = [[25.0, 55.0], [25.0, 55.1], [25.1, 55.1], [25.1, 55.0]];
        $this->assertTrue(Geo::insidePolygon(25.05, 55.05, $square));
        $this->assertFalse(Geo::insidePolygon(25.15, 55.05, $square));

        $lShape = [[25.0, 55.0], [25.0, 55.2], [25.1, 55.2], [25.1, 55.1], [25.2, 55.1], [25.2, 55.0]];
        $this->assertTrue(Geo::insidePolygon(25.15, 55.05, $lShape));
        $this->assertFalse(Geo::insidePolygon(25.15, 55.15, $lShape));   // the "notch"
        $this->assertFalse(Geo::insidePolygon(25.05, 55.05, [[25, 55], [25.1, 55.1]]));   // fewer than 3 corners
    }

    public function test_distance(): void
    {
        $km = Geo::distanceKm(25.2048, 55.2708, 24.4539, 54.3773);   // Dubai – Abu Dhabi
        $this->assertGreaterThan(110, $km);
        $this->assertLessThan(135, $km);
    }
}
