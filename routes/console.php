<?php

use App\Reports\ReportFilters;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tickets:check-sla-breaches')->hourly();
Schedule::command('tickets:send-reminders')->dailyAt('08:00');
Schedule::command('tickets:escalate')->hourly();

// Start of the working day in the business timezone.
Schedule::command('tickets:auto-close')
    ->dailyAt('08:00')
    ->timezone(rescue(fn () => ReportFilters::timezone(), 'Africa/Johannesburg', false));

// 07:00 in the business timezone (falls back if settings are unavailable, e.g. before migrating).
Schedule::command('reports:send-monthly')
    ->dailyAt('07:00')
    ->timezone(rescue(fn () => ReportFilters::timezone(), 'Africa/Johannesburg', false));
