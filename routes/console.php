<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sweep daily for children who have outgrown their class and queue proposals.
Schedule::command('classes:reconcile-transitions')->daily();

// Remind parents about failed child payments once a day.
Schedule::command('payments:send-reminders')->daily();

// Remind parents once for each past month with no student payment recorded.
Schedule::command('payments:send-expired-reminders')->daily();

// Dispatch newsletters once their scheduled time arrives.
Schedule::command('newsletter:dispatch-scheduled')->everyMinute();
