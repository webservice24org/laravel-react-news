<?php

namespace App\Services\Magazine;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;

final class MagazineEditionSchedule
{
    public static function register(Schedule $schedule): void
    {
        if (config('magazine.scheduler_enabled') !== true) {
            return;
        }

        // Both mutexes use the application's standard shared cache store. Never silently
        // fall back to a process-local, file, null or failover cache.
        $store = config('cache.default');
        if (! in_array($store, ['database', 'redis'], true) || config('cache.stores.'.$store.'.driver') !== $store) {
            Log::warning('Magazine scheduler disabled: a shared database or Redis cache is required.');

            return;
        }

        $schedule->command('magazine:generate-drafts')
            ->name('magazine-current-editions')
            ->dailyAt('00:05')
            ->timezone('Asia/Dhaka')
            ->withoutOverlapping(10)
            ->onOneServer();
    }
}
