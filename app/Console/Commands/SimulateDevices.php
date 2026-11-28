<?php

namespace App\Console\Commands;

use App\Gps\DeviceSimulator;
use Illuminate\Console\Command;

/**
 * DEMO ONLY. Moves the demo devices (is_simulated = true). All data is stored as "simulated".
 *   php artisan trackpro:simulate                 one position per demo device, now
 *   php artisan trackpro:simulate --loop          every 10 seconds until you press Ctrl+C
 *   php artisan trackpro:simulate --backfill=3    create the last 3 hours of history (one point per minute)
 * The scheduler also runs it once a minute (routes/console.php).
 */
class SimulateDevices extends Command
{
    protected $signature = 'trackpro:simulate
        {--loop : Keep sending every 10 seconds until stopped}
        {--backfill= : Create this many hours of past demo history instead}';

    protected $description = 'Send SIMULATED GPS positions for demo devices (never used for real devices)';

    public function handle(DeviceSimulator $simulator): int
    {
        if ($hours = (int) $this->option('backfill')) {
            $hours = min(max($hours, 1), 48);
            $this->info("Creating {$hours} hours of simulated history…");
            $result = $simulator->backfill($hours);
            $this->info("Done: {$result['positions']} simulated positions for {$result['devices']} demo devices.");

            return self::SUCCESS;
        }

        do {
            $result = $simulator->tick($this->option('loop') ? 10 : 60);
            $this->info(now()->format('H:i:s')." – sent {$result['sent']} simulated positions ({$result['silent']} demo devices kept silent to show the Offline status)");

            if ($this->option('loop')) {
                sleep(10);
            }
        } while ($this->option('loop'));

        return self::SUCCESS;
    }
}
