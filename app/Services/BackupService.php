<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class BackupService
{
    public function applyConfig(): void
    {
        $defaults = Setting::defaults()['backup_settings'];
        $settings = array_merge($defaults, (array) Setting::getValue('backup_settings', []));

        $password = config('backup.backup.password');
        $encryptionEnabled = (bool) ($settings['encryption_enabled'] ?? false) && filled($password);

        config([
            'backup.backup.verify_backup' => (bool) ($settings['verify_backup'] ?? true),
            'backup.backup.encryption' => $encryptionEnabled ? 'default' : 'none',
            'backup.cleanup.default_strategy.keep_all_backups_for_days' => max(0, (int) ($settings['keep_all_days'] ?? 7)),
            'backup.cleanup.default_strategy.keep_daily_backups_for_days' => max(0, (int) ($settings['keep_daily_days'] ?? 16)),
            'backup.cleanup.default_strategy.keep_weekly_backups_for_weeks' => max(0, (int) ($settings['keep_weekly_weeks'] ?? 8)),
            'backup.cleanup.default_strategy.keep_monthly_backups_for_months' => max(0, (int) ($settings['keep_monthly_months'] ?? 4)),
            'backup.cleanup.default_strategy.keep_yearly_backups_for_years' => max(0, (int) ($settings['keep_yearly_years'] ?? 2)),
            'backup.cleanup.default_strategy.delete_oldest_backups_when_using_more_megabytes_than' => ($settings['max_storage_mb'] ?? 5000) > 0
                ? (int) $settings['max_storage_mb']
                : null,
        ]);
    }

    public function runBackup(string $scope = 'db'): string
    {
        $this->applyConfig();

        $params = ['--disable-notifications' => true];
        $label = 'Full backup (DB + Files) created via Spatie Laravel Backup.';

        if ($scope === 'db') {
            $params['--only-db'] = true;
            $label = 'Database backup created via Spatie Laravel Backup.';
        } elseif ($scope === 'files') {
            $params['--only-files'] = true;
            $label = 'Files backup created via Spatie Laravel Backup.';
        }

        try {
            $this->runArtisan('backup:run', $params);

            return $label;
        } catch (Throwable $e) {
            if ($scope !== 'files' && config('database.default') === 'mysql' && class_exists(ZipArchive::class)) {
                return $this->runPurePhpBackup($scope);
            }

            throw $e;
        }
    }

    public function cleanBackups(): string
    {
        $this->applyConfig();
        $this->runArtisan('backup:clean', ['--disable-notifications' => true]);

        return 'Old backups cleaned up according to retention policy.';
    }

    public function monitorBackups(): string
    {
        $this->applyConfig();
        $this->runArtisan('backup:monitor');

        return 'Backup health monitor check completed.';
    }

    /**
     * @return list<array{name: string, size: int, last_modified: string}>
     */
    public function listBackups(): array
    {
        $diskName = (string) (config('backup.backup.destination.disks')[0] ?? 'local');
        $folder = trim((string) config('backup.backup.name', config('app.name', 'Laravel')), '/');

        try {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($folder)) {
                return [];
            }

            return collect($disk->files($folder))
                ->filter(fn (string $path): bool => str_ends_with($path, '.zip'))
                ->map(fn (string $path): array => [
                    'name' => basename($path),
                    'size' => $disk->size($path),
                    'last_modified' => date('Y-m-d H:i:s', $disk->lastModified($path)),
                ])
                ->sortByDesc('last_modified')
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    public function downloadBackup(string $file): StreamedResponse
    {
        [$disk, $path, $safeName] = $this->resolveBackupPath($file);

        return $disk->download($path, $safeName);
    }

    public function deleteBackup(string $file): void
    {
        [$disk, $path] = $this->resolveBackupPath($file);
        $disk->delete($path);
    }

    /**
     * @return array{0: Filesystem, 1: string, 2: string}
     */
    protected function resolveBackupPath(string $file): array
    {
        $safeName = basename($file);
        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.zip$/', $safeName) === 1, 404);

        $diskName = (string) (config('backup.backup.destination.disks')[0] ?? 'local');
        $folder = trim((string) config('backup.backup.name', config('app.name', 'Laravel')), '/');
        $path = $folder.'/'.$safeName;

        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($path), 404);

        return [$disk, $path, $safeName];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function runArtisan(string $command, array $params = []): void
    {
        $exitCode = Artisan::call($command, $params);

        if ($exitCode !== 0) {
            $output = trim(Artisan::output());
            $summary = $output !== '' ? (strtok($output, "\n#") ?: $output) : "Command {$command} failed with exit code {$exitCode}.";
            throw new RuntimeException(trim($summary));
        }
    }

    protected function runPurePhpBackup(string $scope): string
    {
        $connection = (string) config('database.default', 'mysql');
        $database = (string) config("database.connections.{$connection}.database", 'database');
        $sql = $this->buildMysqlDump($connection, $database);

        $diskName = (string) (config('backup.backup.destination.disks')[0] ?? 'local');
        $folder = trim((string) config('backup.backup.name', config('app.name', 'Laravel')), '/');
        $filename = now()->format('Y-m-d-H-i-s').'.zip';
        $relativePath = $folder.'/'.$filename;

        $disk = Storage::disk($diskName);
        $disk->makeDirectory($folder);
        $fullZipPath = $disk->path($relativePath);

        $zip = new ZipArchive;
        if ($zip->open($fullZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create backup archive at {$relativePath}.");
        }

        $password = config('backup.backup.encryption') !== 'none' ? (string) config('backup.backup.password', '') : '';
        if ($password !== '') {
            $zip->setPassword($password);
        }

        $dumpEntry = "db-dumps/{$connection}-{$database}.sql";
        $zip->addFromString($dumpEntry, $sql);
        if ($password !== '') {
            $zip->setEncryptionName($dumpEntry, ZipArchive::EM_AES_256);
        }

        if ($scope === 'full') {
            $this->addConfiguredFilesToZip($zip, $password);
        }

        $zip->close();

        if (config('backup.backup.verify_backup')) {
            $verify = new ZipArchive;
            if ($verify->open($fullZipPath) !== true || $verify->numFiles < 1) {
                throw new RuntimeException('Backup archive verification failed.');
            }
            $verify->close();
        }

        return $scope === 'full'
            ? 'Full backup (DB + Files) created (pure-PHP fallback).'
            : 'Database backup created (pure-PHP fallback).';
    }

    protected function buildMysqlDump(string $connection, string $database): string
    {
        $pdo = DB::connection($connection)->getPdo();
        $sql = "-- Pure-PHP MySQL Dump ({$database})\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);

        foreach ($tables as $tableRow) {
            $table = (string) $tableRow[0];
            $escapedTable = '`'.str_replace('`', '``', $table).'`';
            $createRow = $pdo->query("SHOW CREATE TABLE {$escapedTable}")->fetch(\PDO::FETCH_NUM);
            if (! $createRow || ! isset($createRow[1])) {
                continue;
            }

            $sql .= "DROP TABLE IF EXISTS {$escapedTable};\n{$createRow[1]};\n\n";

            $rows = $pdo->query("SELECT * FROM {$escapedTable}")->fetchAll(\PDO::FETCH_ASSOC);
            if ($rows === []) {
                continue;
            }

            $columns = implode(', ', array_map(
                fn (string $col): string => '`'.str_replace('`', '``', $col).'`',
                array_keys($rows[0]),
            ));

            foreach (array_chunk($rows, 100) as $chunk) {
                $valuesSql = [];
                foreach ($chunk as $row) {
                    $vals = array_map(
                        fn (mixed $val): string => $val === null ? 'NULL' : $pdo->quote((string) $val),
                        array_values($row),
                    );
                    $valuesSql[] = '('.implode(', ', $vals).')';
                }
                $sql .= "INSERT INTO {$escapedTable} ({$columns}) VALUES\n".implode(",\n", $valuesSql).";\n";
            }

            $sql .= "\n";
        }

        return $sql."SET FOREIGN_KEY_CHECKS=1;\n";
    }

    protected function addConfiguredFilesToZip(ZipArchive $zip, string $password): void
    {
        $includes = (array) config('backup.backup.source.files.include', [base_path()]);
        $excludes = array_map(
            fn (string $p): string => str_replace('\\', '/', rtrim($p, '\\/')),
            (array) config('backup.backup.source.files.exclude', []),
        );
        $base = str_replace('\\', '/', rtrim(base_path(), '\\/'));
        $backupDest = str_replace('\\', '/', storage_path('app'));

        foreach ($includes as $root) {
            if (! is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY,
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $fullPath = str_replace('\\', '/', $file->getPathname());
                if (str_starts_with($fullPath, $backupDest) && str_ends_with($fullPath, '.zip')) {
                    continue;
                }

                $excluded = false;
                foreach ($excludes as $ex) {
                    if ($fullPath === $ex || str_starts_with($fullPath, $ex.'/')) {
                        $excluded = true;
                        break;
                    }
                }
                if ($excluded) {
                    continue;
                }

                $entryName = str_starts_with($fullPath, $base.'/')
                    ? substr($fullPath, strlen($base) + 1)
                    : ltrim($fullPath, '/');

                $zip->addFile($file->getPathname(), $entryName);
                if ($password !== '') {
                    $zip->setEncryptionName($entryName, ZipArchive::EM_AES_256);
                }
            }
        }
    }
}
