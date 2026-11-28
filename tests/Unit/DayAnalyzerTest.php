<?php

namespace Tests\Unit;

use App\Reports\DayAnalyzer;
use App\Tracking\TripDetector;
use PHPUnit\Framework\TestCase;

/** Daily totals, overspeed and idle detection (no database). Run with: php artisan test --filter=DayAnalyzerTest */
class DayAnalyzerTest extends TestCase
{
    private function analyzer(): DayAnalyzer
    {
        return new DayAnalyzer(new TripDetector, 5, 5, 30);
    }

    private function point(int $t, float $lng, float $speed, ?bool $ignition, string $source = 'device'): array
    {
        return ['t' => $t, 'lat' => 25.2, 'lng' => $lng, 'speed' => $speed, 'ignition' => $ignition, 'source' => $source];
    }

    /** 10 min parked, 8 min idling, 30 min driving (5 min at 110), 12 min parked – then a short drive after local midnight. */
    private function scenario(): array
    {
        $t0 = strtotime('2026-10-29T01:00:00Z');   // 05:00 in Dubai
        $pts = [];
        $lng = 55.27;
        $kmPerDeg = 111.32 * cos(deg2rad(25.2));
        for ($i = 0; $i < 10; $i++) $pts[] = $this->point($t0 + $i * 60, $lng, 0, false, 'simulated');
        for ($i = 10; $i < 18; $i++) $pts[] = $this->point($t0 + $i * 60, $lng, 0, true, 'simulated');
        for ($i = 18; $i < 48; $i++) {
            $speed = ($i >= 30 && $i < 35) ? 110 : 60;
            $lng += $speed / 60 / $kmPerDeg;
            $pts[] = $this->point($t0 + $i * 60, $lng, $speed, true, 'simulated');
        }
        for ($i = 48; $i < 60; $i++) $pts[] = $this->point($t0 + $i * 60, $lng, 0, false, 'simulated');

        $t1 = strtotime('2026-10-29T20:30:00Z');   // 00:30 next day in Dubai
        for ($i = 0; $i < 15; $i++) {
            $lng += 50 / 60 / $kmPerDeg;
            $pts[] = $this->point($t1 + $i * 60, $lng, 50, true);
        }
        for ($i = 15; $i < 25; $i++) $pts[] = $this->point($t1 + $i * 60, $lng, 0, false);

        return $pts;
    }

    public function test_days_are_split_in_the_company_time_zone(): void
    {
        $a = $this->analyzer()->analyze($this->scenario(), 80, 'Asia/Dubai', strtotime('2026-10-30T12:00:00Z'));

        $this->assertSame(['2026-10-29', '2026-10-30'], array_keys($a['days']));
        $d1 = $a['days']['2026-10-29'];
        $this->assertSame(1, $d1['trips']);
        $this->assertEqualsWithDelta(34, $d1['distance_km'], 3);
        $this->assertSame(1, $d1['overspeed_count']);
        $this->assertEquals(110, $d1['max_speed_kmh']);
        $this->assertSame(480, $d1['idle_s']);
        $this->assertSame('simulated', $d1['source']);
        $this->assertSame('device', $a['days']['2026-10-30']['source']);
    }

    public function test_overspeed_and_idle_events(): void
    {
        $a = $this->analyzer()->analyze($this->scenario(), 80, 'Asia/Dubai');
        $this->assertCount(1, $a['overspeed']);
        $this->assertSame(300, $a['overspeed'][0]['duration_s']);
        $this->assertEquals(110, $a['overspeed'][0]['max_speed_kmh']);
        $this->assertCount(1, $a['idle']);
        $this->assertSame(480, $a['idle'][0]['duration_s']);
    }

    public function test_short_idle_and_unknown_ignition_are_not_idle(): void
    {
        $t = 1_800_000_000;
        $short = [$this->point($t, 55, 0, true), $this->point($t + 60, 55, 0, true), $this->point($t + 120, 55, 0, true), $this->point($t + 240, 55, 30, true)];
        $this->assertSame([], $this->analyzer()->idleEvents($short));

        $unknown = array_map(fn ($i) => $this->point($t + $i * 60, 55, 0, null), range(0, 9));
        $this->assertSame([], $this->analyzer()->idleEvents($unknown));
    }

    public function test_source_merging_never_hides_simulated_data(): void
    {
        $this->assertSame('mixed', DayAnalyzer::source(['device', 'simulated']));
        $this->assertSame('simulated', DayAnalyzer::source(['simulated']));
        $this->assertSame([], $this->analyzer()->analyze([], 80, 'Asia/Dubai')['days']);
    }
}
