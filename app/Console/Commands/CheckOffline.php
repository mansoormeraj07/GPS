<?php

namespace App\Console\Commands;

use App\Alerts\OfflineMonitor;
use Illuminate\Console\Command;

/** php artisan trackpro:check-offline   (the scheduler runs it every 5 minutes) */
class CheckOffline extends Command
{
    protected $signature = 'trackpro:check-offline';

    protected $description = 'Create "vehicle offline" / "back online" alerts';

    public function handle(OfflineMonitor $monitor): int
    {
        $result = $monitor->run();
        $this->info("Offline alerts: {$result['offline']}, back online: {$result['online']}.");

        return self::SUCCESS;
    }
}
