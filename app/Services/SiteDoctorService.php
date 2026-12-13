<?php

namespace App\Services;

use App\Pdf\BinaryDetector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SiteDoctorService
{
    public function __construct(protected BinaryDetector $detector) {}

    /**
     * @return array{
     *     summary: array{passed: int, warnings: int, failed: int},
     *     checked_at: string,
     *     checks: list<array{id: string, category: string, label: string, status: string, detail: string}>
     * }
     */
    public function diagnose(): array
    {
        $checks = [];

        // 1. PHP & Environment
        $phpOk = version_compare(PHP_VERSION, '8.4.0', '>=');
        $checks[] = [
            'id' => 'php_version',
            'category' => 'Environment',
            'label' => 'PHP Version',
            'status' => $phpOk ? 'pass' : 'fail',
            'detail' => 'PHP '.PHP_VERSION.' (8.4+ required)',
        ];

        $checks[] = [
            'id' => 'app_key',
            'category' => 'Environment',
            'label' => 'Application Key',
            'status' => filled(config('app.key')) ? 'pass' : 'fail',
            'detail' => filled(config('app.key')) ? 'APP_KEY is configured' : 'APP_KEY is missing',
        ];

        $isProd = app()->isProduction();
        $debugOn = (bool) config('app.debug');
        $checks[] = [
            'id' => 'app_debug',
            'category' => 'Environment',
            'label' => 'Debug Mode',
            'status' => ($isProd && $debugOn) ? 'warn' : 'pass',
            'detail' => $debugOn ? 'APP_DEBUG=true ('.config('app.env').')' : 'APP_DEBUG=false',
        ];

        // 2. Database
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $ms = round((microtime(true) - $start) * 1000, 1);
            $checks[] = [
                'id' => 'db_connection',
                'category' => 'Database',
                'label' => 'Database Connection',
                'status' => 'pass',
                'detail' => sprintf('%s connected in %sms', config('database.default'), $ms),
            ];
        } catch (Throwable $e) {
            $checks[] = [
                'id' => 'db_connection',
                'category' => 'Database',
                'label' => 'Database Connection',
                'status' => 'fail',
                'detail' => $e->getMessage(),
            ];
        }

        // 3. Storage & Disk
        $writablePaths = [
            'storage' => storage_path(),
            'storage/app/tmp' => storage_path('app/tmp'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        foreach ($writablePaths as $label => $path) {
            if ($label === 'storage/app/tmp' && ! is_dir($path)) {
                File::ensureDirectoryExists($path);
            }
            $writable = is_dir($path) && is_writable($path);
            $checks[] = [
                'id' => 'writable_'.str_replace('/', '_', $label),
                'category' => 'Storage',
                'label' => "Writable: {$label}",
                'status' => $writable ? 'pass' : 'fail',
                'detail' => $writable ? 'Writable' : 'Directory missing or not writable',
            ];
        }

        $freeBytes = @disk_free_space(storage_path());
        $freeGb = $freeBytes !== false ? round($freeBytes / (1024 ** 3), 2) : null;
        $checks[] = [
            'id' => 'disk_space',
            'category' => 'Storage',
            'label' => 'Disk Free Space',
            'status' => $freeGb === null ? 'warn' : ($freeGb < 1.0 ? 'warn' : 'pass'),
            'detail' => $freeGb !== null ? "{$freeGb} GB available" : 'Unable to determine free disk space',
        ];

        $tmpFiles = is_dir(storage_path('app/tmp')) ? count(File::directories(storage_path('app/tmp'))) : 0;
        $checks[] = [
            'id' => 'tmp_jobs',
            'category' => 'Storage',
            'label' => 'Temporary Job Folders',
            'status' => $tmpFiles > 200 ? 'warn' : 'pass',
            'detail' => "{$tmpFiles} folder(s) in storage/app/tmp",
        ];

        // 4. Queue & Failed Jobs
        $queueDriver = (string) config('queue.default', 'sync');
        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        $checks[] = [
            'id' => 'queue_health',
            'category' => 'Queue',
            'label' => 'Queue & Failed Jobs',
            'status' => $failedJobs > 0 ? 'warn' : 'pass',
            'detail' => "Driver: {$queueDriver} | Pending: {$pendingJobs} | Failed: {$failedJobs}",
        ];

        // 5. Required PHP Extensions
        $requiredExts = ['pdo', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'gd', 'zip'];
        $missingExts = array_values(array_filter($requiredExts, fn (string $ext): bool => ! extension_loaded($ext)));
        $checks[] = [
            'id' => 'php_extensions',
            'category' => 'Extensions',
            'label' => 'Required PHP Extensions',
            'status' => $missingExts === [] ? 'pass' : 'fail',
            'detail' => $missingExts === []
                ? 'All '.count($requiredExts).' required extensions loaded'
                : 'Missing: '.implode(', ', $missingExts),
        ];

        // 6. Optional Binaries
        $binaries = array_keys(config('pdftools.binaries', []));
        $available = array_values(array_filter($binaries, fn (string $bin): bool => $this->detector->hasBinary($bin)));
        $checks[] = [
            'id' => 'system_binaries',
            'category' => 'Binaries',
            'label' => 'Optional PDF/Image Binaries',
            'status' => $available === [] ? 'warn' : 'pass',
            'detail' => $available === []
                ? 'None detected (using pure-PHP fallbacks)'
                : 'Available: '.implode(', ', $available),
        ];

        $passed = count(array_filter($checks, fn (array $c): bool => $c['status'] === 'pass'));
        $warnings = count(array_filter($checks, fn (array $c): bool => $c['status'] === 'warn'));
        $failed = count(array_filter($checks, fn (array $c): bool => $c['status'] === 'fail'));

        return [
            'summary' => [
                'passed' => $passed,
                'warnings' => $warnings,
                'failed' => $failed,
            ],
            'checked_at' => now()->toDateTimeString(),
            'checks' => $checks,
        ];
    }
}
