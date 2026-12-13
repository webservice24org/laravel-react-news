<?php

use App\Services\Magazine\MagazineEditionSchedule;
use Illuminate\Console\Scheduling\Schedule as ConsoleSchedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:publish-scheduled')
    ->everyMinute();

MagazineEditionSchedule::register(app(ConsoleSchedule::class));
