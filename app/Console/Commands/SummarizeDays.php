<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Vehicle;
use App\Reports\DaySummaryStore;
use App\Reports\ReportService;
use App\Support\TenantContext;
use Illuminate\Console\Command;

/**
 * php artisan trackpro:summarize-days            (the scheduler runs it every night)
 * php artisan trackpro:summarize-days --days=30  (recalculate the last 30 days, e.g. after late device data)
 *
 * Pre-calculates the daily totals used by the daily, monthly and distance reports,
 * so those reports open quickly.
 */
class SummarizeDays extends Command
{
    protected $signature = 'trackpro:summarize-days {--days=2 : How many past days to (re)calculate}';

    protected $description = 'Pre-calculate daily vehicle totals for reports';

    public function handle(DaySummaryStore $store, TenantContext $tenant): int
    {
        $days = max(1, min(400, (int) $this->option('days')));
        $count = 0;

        $tenant->runAsPlatform(function () use ($store, $days, &$count) {
            Company::query()->orderBy('id')->each(function (Company $company) use ($store, $days, &$count) {
                $tz = $company->timezone ?: 'UTC';
                Vehicle::where('company_id', $company->id)->orderBy('id')->each(function (Vehicle $vehicle) use ($store, $days, $tz, &$count) {
                    for ($i = $days; $i >= 1; $i--) {
                        $store->get($vehicle, now($tz)->subDays($i), $tz, ReportService::speedLimit($vehicle), refresh: true);
                        $count++;
                    }
                });
            });
        });

        $this->info("Calculated {$count} vehicle-days.");

        return self::SUCCESS;
    }
}
