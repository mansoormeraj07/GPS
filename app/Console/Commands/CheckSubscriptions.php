<?php

namespace App\Console\Commands;

use App\Billing\SubscriptionService;
use Illuminate\Console\Command;

/** php artisan trackpro:check-subscriptions   (the scheduler runs it every day) */
class CheckSubscriptions extends Command
{
    protected $signature = 'trackpro:check-subscriptions';

    protected $description = 'Send subscription expiry warnings, expire ended subscriptions, suspend after the grace period';

    public function handle(SubscriptionService $subscriptions): int
    {
        $result = $subscriptions->checkExpiries();
        $this->info("Warnings sent: {$result['warned']}, expired: {$result['expired']}, suspended: {$result['suspended']}.");

        return self::SUCCESS;
    }
}
