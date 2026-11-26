<?php

use Illuminate\Support\Facades\Schedule;

// Every morning: renewal reminders, and ended subscriptions go to staff for approval.
// Runs inside DDEV through the "scheduler" daemon in .ddev/config.yaml (php artisan schedule:work).
Schedule::command('subscriptions:check')
    ->dailyAt('07:00')
    ->timezone('Europe/Brussels')
    ->withoutOverlapping();
