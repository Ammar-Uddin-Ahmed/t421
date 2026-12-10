<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// D-8: delete hidden chat messages and closed reports past their retention period.
Schedule::command('lisan:purge-moderation-data')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('lisan:check-teacher-credentials')->dailyAt('03:30')->withoutOverlapping();
