<?php

/*
 * TrackPro GPS – REPLACES Laravel's default routes/console.php.
 * Scheduled tasks (run by one cron job every minute on the server: php artisan schedule:run).
 */

use Illuminate\Support\Facades\Schedule;

// Remove API tokens that expired more than a day ago
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// DEMO ONLY: move the simulated demo devices once a minute.
// Remove this line when only real devices are used.
Schedule::command('trackpro:simulate')->everyMinute()->withoutOverlapping();

// Delete refused GPS messages older than 7 days
Schedule::call(fn () => \App\Models\IngestRejection::where('received_at', '<', now()->subDays(7))->delete())->daily();

// Phase 6 – alerts, subscriptions, reports
Schedule::command('trackpro:check-offline')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('trackpro:check-subscriptions')->dailyAt('06:00');
Schedule::command('trackpro:summarize-days')->dailyAt('01:30')->withoutOverlapping();

// Delete alerts older than 180 days (change the number if you need to keep them longer)
Schedule::call(fn () => \Illuminate\Support\Facades\DB::table('alerts')->where('occurred_at', '<', now()->subDays(180))->delete())->daily();
