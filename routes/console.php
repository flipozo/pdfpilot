<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pdftools:cleanup')->everyTenMinutes();

if (config('pdftools.shared_hosting') && config('queue.default') === 'database') {
    Schedule::command('queue:work --queue=pdf-priority,pdf,default --stop-when-empty --max-time=50')
        ->everyMinute()
        ->withoutOverlapping();
}
