<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('webhooks:retry')->everyMinute()->withoutOverlapping();
Schedule::command('sensors:check-offline')->everyMinute()->withoutOverlapping();
