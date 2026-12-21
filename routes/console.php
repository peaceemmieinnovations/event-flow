<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('soirra:send-reminders')->everyFiveMinutes();
Schedule::command('soirra:expire-pending')->everyFiveMinutes();

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
