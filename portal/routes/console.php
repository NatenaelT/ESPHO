<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
| Designed for shared hosting: a single cron entry runs `schedule:run` every minute.
| All tasks are bounded and non-overlapping; the queue worker drains and exits.
*/

Schedule::command('queue:work --stop-when-empty --max-time=45 --timeout=30 --tries=3')
    ->everyMinute()->withoutOverlapping(5)->runInBackground();

Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('memberships:send-reminders')->dailyAt('06:00')->timezone('Africa/Addis_Ababa')->withoutOverlapping();
Schedule::command('memberships:expire')->dailyAt('00:15')->timezone('Africa/Addis_Ababa')->withoutOverlapping();
Schedule::command('content:publish-scheduled')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('social:share-due')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('social:import-facebook --limit=25')->hourly()->withoutOverlapping()
    ->when(fn () => config('services.facebook.page_id') && config('services.facebook.page_token'));
Schedule::command('notify:new-content')->everyTenMinutes()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->daily();
Schedule::command('auth:clear-resets')->daily();
Schedule::command('society:backup')->dailyAt('02:30')->timezone('Africa/Addis_Ababa')->withoutOverlapping();
Schedule::call(fn () => Cache::forever('scheduler:last_run', now()->toIso8601String()))->name('scheduler-heartbeat')->everyMinute();
Schedule::command('site:optimize')->dailyAt('03:30')->timezone('Africa/Addis_Ababa')->withoutOverlapping(30);
