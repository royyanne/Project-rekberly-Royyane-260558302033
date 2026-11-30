<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('transactions:expire-overdue')->hourly();
Schedule::command('transactions:auto-complete')->hourly();
Schedule::command('transactions:send-reminders')->everyFifteenMinutes();
