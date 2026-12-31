<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Background jobs (payslip emails, reminders) run on the database queue. On hosting without a
 * permanent worker, the single cron entry `* * * * * php artisan schedule:run` drains the queue
 * every minute.
 */
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=55')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Statutory returns due within a week or overdue: one email a day to each employer's admins and HR.
Schedule::command('zamsmart:filing-reminders')->dailyAt('07:30')->timezone('Africa/Lusaka')->withoutOverlapping();

// WhatsApp statutory reminders (WaAPI): sent 7 days and 2 days before the 10th-of-month deadline.
Schedule::command('compliance:send-whatsapp-reminders')->dailyAt('08:00')->timezone('Africa/Lusaka')->withoutOverlapping();

// Lenco: confirm online invoice payments whose webhook never arrived (no-op until LENCO_ENABLED=true).
Schedule::command('lenco:reconcile')->everyFifteenMinutes()->withoutOverlapping();

// Smart attendance: send COB clock-out prompts & auto-close shifts away from site >= 20 min past shift end.
Schedule::command('zamsmart:attendance-automation')->everyFiveMinutes()->timezone('Africa/Lusaka')->withoutOverlapping();

// Auto-probation: activate employees whose probation end date has passed and record an audit log entry.
Schedule::command('zamsmart:process-probations')->dailyAt('06:30')->timezone('Africa/Lusaka')->withoutOverlapping();
