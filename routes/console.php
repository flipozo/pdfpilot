<?php

use App\Models\Setting;
use App\Services\BackupService;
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

try {
    $backupSettings = array_merge(
        Setting::defaults()['backup_settings'],
        (array) Setting::getValue('backup_settings', []),
    );

    if (! empty($backupSettings['schedule_enabled'])) {
        $scope = in_array($backupSettings['default_scope'] ?? 'db', ['db', 'files', 'full'], true)
            ? (string) $backupSettings['default_scope']
            : 'db';
        $time = preg_match('/^\d{2}:\d{2}$/', (string) ($backupSettings['schedule_time'] ?? '')) === 1
            ? (string) $backupSettings['schedule_time']
            : '02:00';

        $backupEvent = Schedule::call(fn () => app(BackupService::class)->runBackup($scope))
            ->name('pdftools:backup-run')
            ->withoutOverlapping();

        if (($backupSettings['schedule_frequency'] ?? 'daily') === 'weekly') {
            $backupEvent->weeklyOn(0, $time);
        } else {
            $backupEvent->dailyAt($time);
        }

        Schedule::call(fn () => app(BackupService::class)->cleanBackups())
            ->name('pdftools:backup-clean')
            ->dailyAt($time)
            ->withoutOverlapping();

        Schedule::call(fn () => app(BackupService::class)->monitorBackups())
            ->name('pdftools:backup-monitor')
            ->dailyAt($time)
            ->withoutOverlapping();
    }
} catch (Throwable) {
    // Settings table may not exist during initial install/migrations.
}
