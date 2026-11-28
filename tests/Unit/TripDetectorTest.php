<?php

namespace Tests\Unit;

use App\Enums\VehicleStatus;
use App\Tracking\TripDetector;
use PHPUnit\Framework\TestCase;

/**
 * Trip detection and vehicle status rules (plain PHP, no database).
 * Run with:  php artisan test --filter=TripDetectorTest
 */
class TripDetectorTest extends TestCase
{
    private const T0 = 1_793_000_000;

    private array $points = [];

    private int $t = self::T0;

    private float $lat = 25.1;

    /** Adds one point per minute for $minutes minutes, driving north at $speed km/h. */
    private function drive(int $minutes, float $speed, ?bool $ignition = true, string $source = 'simulated'): void
    {
        for ($i = 0; $i < $minutes; $i++) {
            $this->t += 60;
            if ($speed > 0) {
                $this->lat += $speed / 60 / 111;
            }
            $this->points[] = ['t' => $this->t, 'lat' => $this->lat, 'lng' => 55.3, 'speed' => $speed, 'ignition' => $ignition, 'source' => $source];
        }
    }

    private function detect(int $nowOffset = 3600): array
    {
        return (new TripDetector(5, 5, 0.2, 30))->detect($this->points, $this->t + $nowOffset);
    }

    public function test_drive_stop_drive_with_ignition_off_makes_two_trips(): void
    {
        $this->drive(3, 0, false);
        $this->drive(20, 60);
        $this->drive(2, 0);          // traffic light
        $this->drive(10, 60);
        $this->drive(2, 0, true);    // idling
        $this->drive(8, 0, false);   // parked, engine off
        $this->drive(15, 40);
        $this->drive(10, 0, false);

        $trips = $this->detect();

        $this->assertCount(2, $trips);
        $this->assertEqualsWithDelta(30, $trips[0]['distance_km'], 0.3);
        $this->assertSame(120, $trips[0]['idle_s']);
        $this->assertSame(32 * 60, $trips[0]['duration_s']);
        $this->assertEquals(60.0, $trips[0]['max_speed_kmh']);
        $this->assertEqualsWithDelta(10, $trips[1]['distance_km'], 0.2);
        $this->assertSame('simulated', $trips[0]['source']);
        $this->assertFalse($trips[1]['in_progress']);
    }

    public function test_a_long_stop_splits_trips_even_without_ignition_data(): void
    {
        $this->drive(10, 50, null, 'device');
        $this->drive(6, 0, null, 'device');
        $this->drive(10, 50, null, 'device');

        $trips = $this->detect();

        $this->assertCount(2, $trips);
        $this->assertSame('device', $trips[0]['source']);
    }

    public function test_a_short_stop_stays_inside_the_trip_as_idle_time(): void
    {
        $this->drive(10, 50);
        $this->drive(4, 0);
        $this->drive(10, 50);

        $trips = $this->detect();

        $this->assertCount(1, $trips);
        $this->assertSame(240, $trips[0]['idle_s']);
    }

    public function test_a_data_gap_splits_trips(): void
    {
        $this->drive(10, 50);
        $this->t += 40 * 60;
        $this->drive(10, 50);

        $this->assertCount(2, $this->detect());
    }

    public function test_gps_drift_while_parked_is_not_a_trip(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->t += 60;
            $this->points[] = ['t' => $this->t, 'lat' => 25.1 + ($i === 10 ? 0.0002 : 0), 'lng' => 55.3, 'speed' => $i === 10 ? 6 : 0, 'ignition' => false, 'source' => 'device'];
        }

        $this->assertSame([], $this->detect());
    }

    public function test_the_last_trip_is_in_progress_when_data_is_recent(): void
    {
        $this->drive(10, 50);

        $trips = $this->detect(30);

        $this->assertCount(1, $trips);
        $this->assertTrue($trips[0]['in_progress']);
    }

    public function test_simulated_and_real_points_together_are_marked_mixed_never_real(): void
    {
        $this->drive(5, 50, true, 'simulated');
        $this->drive(5, 50, true, 'device');

        $this->assertSame('mixed', $this->detect()[0]['source']);
    }

    public function test_no_points_no_trips(): void
    {
        $this->assertSame([], (new TripDetector)->detect([]));
    }

    public function test_vehicle_status_rules(): void
    {
        $now = self::T0;

        $this->assertSame(VehicleStatus::Moving, VehicleStatus::evaluate($now - 30, 42, $now, 10, 5));
        $this->assertSame(VehicleStatus::Idle, VehicleStatus::evaluate($now - 30, 0, $now, 10, 5));
        $this->assertSame(VehicleStatus::Idle, VehicleStatus::evaluate($now - 30, 4.9, $now, 10, 5));
        $this->assertSame(VehicleStatus::Offline, VehicleStatus::evaluate($now - 11 * 60, 60, $now, 10, 5));
        $this->assertSame(VehicleStatus::Offline, VehicleStatus::evaluate(null, null, $now, 10, 5));
    }
}
