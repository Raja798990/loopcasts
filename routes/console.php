<?php

use Illuminate\Support\Facades\Schedule;

// Runs inside DDEV through the "scheduler" daemon in .ddev/config.yaml (php artisan schedule:work).

// Every morning: renewal reminders, and ended subscriptions go to staff for approval.
Schedule::command('subscriptions:check')
    ->dailyAt('07:00')
    ->timezone('Europe/Brussels')
    ->withoutOverlapping();

// Every night: database dump + copy of the invoice register, 14 days kept.
Schedule::command('backup:run')
    ->dailyAt('02:30')
    ->timezone('Europe/Brussels')
    ->withoutOverlapping();
