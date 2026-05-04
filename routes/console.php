<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('expenses:process-recurring')
    ->dailyAt('06:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('automation:run')
    ->dailyAt('06:30')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('loans:run-reminders')
    ->dailyAt('06:15')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('invoices:remind-clients')
    ->dailyAt('06:45')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('quotations:expire')
    ->dailyAt('06:50')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('leads:followup-reminders')
    ->dailyAt('06:55')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('stock:alert-low')
    ->dailyAt('07:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tasks:notify-due')
    ->dailyAt('07:05')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('db:backup')
    ->dailyAt('02:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('audit:purge --older-than=365')
    ->weeklyOn(1, '03:00')   // Mondays 03:00
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('reports:send-monthly-digest')
    ->monthlyOn(1, '06:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();
