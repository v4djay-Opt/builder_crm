<?php

use Illuminate\Support\Facades\Schedule;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::command('crm:expire-holds')->everyMinute()->withoutOverlapping();
Schedule::command('crm:process-integrations')->everyFiveMinutes()->withoutOverlapping();
