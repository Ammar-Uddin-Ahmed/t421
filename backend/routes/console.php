<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// D-8: delete hidden chat messages and closed reports past their retention period.
Schedule::command('lisan:purge-moderation-data')->dailyAt('03:15')->withoutOverlapping();

// F-091: delete voice recordings past lisan.speech.retention_days (default 90).
Schedule::command('lisan:purge-voice-recordings')->dailyAt('03:30')->withoutOverlapping();

// F-093 (docs/research/43 s4): erase flagged AI text, old AI decision logs and unused AI conversations.
Schedule::command('lisan:purge-ai-data')->dailyAt('03:45')->withoutOverlapping();
