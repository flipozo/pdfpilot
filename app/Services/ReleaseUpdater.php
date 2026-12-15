<?php

namespace App\Services;

use Illuminate\Contracts\Console\Kernel;
use RuntimeException;
use Throwable;
use ZipArchive;

/** File operations must work even when the application cannot boot. */
class ReleaseUpdater
{
    private string $directory;

    public function __construct(private string $root)
    {
        $this->directory = $root.'/storage/framework/pdfpilot-updates';
    }

    private function ensure(bool $valid, string $message): void
    {
        if (! $valid) {
            throw new RuntimeException($message);
        }
    }

    private function folder(string $path): void
    {
        $this->ensure(is_dir($path) || mkdir($path, 0755, true), 'Cannot create update directory.');
    }

    private function write(string $path, string $data): void
    {
        $this->folder(dirname($path));
        $temp = tempnam(dirname($path), '.update-');
        $this->ensure($temp !== false && file_put_contents($temp, $data) === strlen($data), 'Write failed. Check free space.');
        chmod($temp, is_file($path) ? fileperms($path) & 0777 : 0644);
        $this->ensure(rename($temp, $path), 'Cannot replace '.basename($path));
        if (function_exists('opcache_invalidate') && str_ends_with($path, '.php')) {
            opcache_invalidate($path, true);
        }
    }

    private function exclusive(callable $operation): array
    {
        $this->folder($this->directory);
        $lock = fopen($this->directory.'/lock', 'c');
        $this->ensure($lock && flock($lock, LOCK_EX | LOCK_NB), 'An update step is already running. Retry shortly.');
        try {
            return $operation();
        } finally {
            fclose($lock);
        }
    }

    private function state(): array
    {
        $file = $this->directory.'/state.json';

        return is_file($file) ? json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) : [];
    }

    private function save(array $state): array
    {
        $state['updated'] = gmdate('c');
        $this->write($this->directory.'/state.json', json_encode($state, JSON_THROW_ON_ERROR));

        return $this->summary($state);
    }

    private function summary(array $state): array
    {
        $count = count($state['files'] ?? []);
        $ratio = ($state['offset'] ?? 0) / max(1, $count);
        $percent = match ($state['phase'] ?? '') {
            'prepare' => 40 * $ratio,
            'backup' => 42,
            'maintenance' => 50,
            'install', 'restore' => 50 + 40 * $ratio,
            'migrate' => 92,
            'finish' => 98,
            'complete', 'restored', 'cancelled' => 100,
            default => 0,
        };

        return array_intersect_key($state, array_flip(['phase', 'updated', 'version', 'error', 'backup', 'from'])) + [
            'percent' => (int) $percent,
            'done' => $percent === 100,
        ];
    }

    public function history(): array
    {
        $state = $this->state();

        return $state ? [$this->summary($state), ...$state['history']] : [];
    }

    private function target(string $name): string
    {
        $this->ensure((bool) preg_match('~\A(?:(?:app|config|routes|lang|resources|database/migrations|public/(?:assets|build|fonts))/[A-Za-z0-9_./@+-]+|bootstrap/(?:app|providers)\.php|public/index\.php|artisan|VERSION)\z~D', $name)
            && ! str_contains($name, '..') && ! str_contains($name, '/.') && ! str_contains($name, '//')
            && $name !== 'app/Services/ReleaseUpdater.php', 'Unexpected package path.');
        $path = $this->root;
        foreach (explode('/', $name) as $part) {
            $path .= '/'.$part;
            $this->ensure(! is_link($path), 'Update paths cannot contain symbolic links.');
        }

        return $path;
    }

    /** The admin endpoint supplies a server-generated, single-update credential. */
    public function start(string $archive, string $secret): array
    {
        return $this->exclusive(function () use ($archive, $secret): array {
            $history = $this->history();
            $this->ensure(! $history || $history[0]['done'], 'Resume or cancel the current update first.');
            $this->ensure(PHP_VERSION_ID >= 80400 && class_exists(ZipArchive::class) && extension_loaded('mbstring'), 'PHP 8.4+, mbstring and ZIP are required.');
            $this->ensure(is_writable($this->root.'/bootstrap/cache') && is_writable($this->root.'/storage/framework'), 'Check cache and storage permissions.');
            $zip = new ZipArchive;
            $this->ensure($zip->open($archive) === true, 'Cannot open update ZIP.');
            $info = $zip->statName('release.json');
            $this->ensure($info && $info['size'] < 2000000, 'Choose a PDFPilot update ZIP containing release.json.');
            $manifest = json_decode($zip->getFromName('release.json'), true, 512, JSON_THROW_ON_ERROR);
            $version = $manifest['version'] ?? '';
            $from = is_file($this->root.'/VERSION') ? trim(file_get_contents($this->root.'/VERSION')) : 'legacy';
            $this->ensure(preg_match('/^\d+\.\d+\.\d+$/D', $version) && ($from === 'legacy' || version_compare($version, $from, '>')), 'Choose a newer release.');
            $this->ensure(hash_file('sha256', $this->root.'/composer.lock') === ($manifest['composer'] ?? ''), 'PHP dependencies have changed. Install the full release on staging first.');
            $files = $manifest['files'] ?? [];
            $this->ensure(is_array($files) && count($files) < 10000 && count($files) + 1 === $zip->numFiles
                && isset($files['public/build/manifest.json'], $files['routes/web.php'], $files['app/Http/Controllers/Admin/AdminDashboardController.php'], $files['VERSION'])
                && trim((string) $zip->getFromName('VERSION', 64)) === $version, 'Incomplete update package.');
            $bytes = filesize($archive);
            foreach ($files as $name => $hash) {
                $target = $this->target($name);
                $entry = $zip->statName($name);
                $this->ensure($entry && $entry['size'] <= 33554432 && preg_match('/^[a-f0-9]{64}$/D', $hash), 'Invalid file in release.');
                $parent = dirname($target);
                while (! is_dir($parent)) {
                    $parent = dirname($parent);
                }
                $this->ensure(is_writable($parent) && (! file_exists($target) || (is_file($target) && is_readable($target))), 'Check permissions for '.$name);
                $bytes += $entry['size'] + (is_file($target) ? filesize($target) : 0);
            }
            $zip->close();
            $space = disk_free_space($this->directory);
            $this->ensure($space === false || $space > $bytes + 67108864, 'Insufficient disk space for staging and backup.');
            $id = bin2hex(random_bytes(12));
            $dir = $this->directory.'/'.$id;
            $this->folder($dir);
            $this->ensure(copy($archive, $dir.'/update.zip'), 'Cannot store the update.');

            return $this->save([
                'id' => $id, 'version' => $version, 'from' => $from, 'phase' => 'prepare', 'offset' => 0,
                'files' => $files, 'original' => [], 'token' => hash('sha256', $secret), 'expires' => time() + 7200,
                'history' => array_slice($history, 0, 19),
            ]);
        });
    }

    private function batch(array &$state, string $dir): void
    {
        $names = array_keys($state['files']);
        $phase = $state['phase'];
        if ($phase === 'prepare') {
            $zip = new ZipArchive;
            $this->ensure($zip->open($dir.'/update.zip') === true, 'Cannot reopen package.');
        }
        $end = microtime(true) + 3;
        $limit = min(count($names), $state['offset'] + 60);
        while ($state['offset'] < $limit && microtime(true) < $end) {
            $name = $names[$state['offset']];
            $target = $this->target($name);
            $hash = $state['files'][$name];
            $current = is_file($target) ? hash_file('sha256', $target) : null;
            if ($phase === 'prepare') {
                $bytes = $zip->getFromName($name);
                $this->ensure(is_string($bytes) && hash('sha256', $bytes) === $hash, 'Package checksum failed for '.$name);
                $state['original'][$name] = $current;
                if ($current !== $hash) {
                    $this->write($dir.'/new/'.$name, $bytes);
                    if ($current !== null) {
                        $this->write($dir.'/old/'.$name, file_get_contents($target));
                    }
                }
            } else {
                $old = $state['original'][$name];
                $wanted = $phase === 'install' ? $hash : $old;
                if ($current !== $wanted && ! ($phase === 'restore' && $current !== $hash)) {
                    $this->ensure($current === ($phase === 'install' ? $old : $hash), 'File changed during update: '.$name);
                    if ($wanted === null) {
                        $this->ensure(unlink($target), 'Cannot remove new file.');
                    } else {
                        $file = $dir.($phase === 'install' ? '/new/' : '/old/').$name;
                        $bytes = file_get_contents($file);
                        $this->ensure(hash('sha256', $bytes) === $wanted, 'Staged file checksum failed.');
                        $this->write($target, $bytes);
                    }
                }
            }
            $state['offset']++;
        }
        if ($state['offset'] === count($names)) {
            $state['phase'] = match ($phase) {
                'prepare' => 'backup', 'install' => 'migrate', 'restore' => 'finish',
            };
            $state['offset'] = 0;
        }
    }

    private function boot(): Kernel
    {
        require_once $this->root.'/vendor/autoload.php';
        $app = require $this->root.'/bootstrap/app.php';
        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();

        return $kernel;
    }

    private function command(Kernel $kernel, string $command, array $options = []): void
    {
        $this->ensure($kernel->call($command, $options + ['--no-interaction' => true]) === 0, $command.' failed. Check the Laravel log.');
    }

    private function clearCaches(): void
    {
        foreach (['config.php', 'events.php', 'routes-*.php', 'services.php', 'packages.php'] as $pattern) {
            foreach (glob($this->root.'/bootstrap/cache/'.$pattern) as $file) {
                $this->ensure(unlink($file), 'Could not clear cached configuration.');
            }
        }
        $this->folder($this->root.'/storage/framework/views');
    }

    private function migrate(): void
    {
        $this->clearCaches();
        $kernel = $this->boot();
        $this->command($kernel, 'migrate', ['--force' => true]);
        $migrator = app('migrator');
        $pending = array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $migrator->getRepository()->getRan());
        $this->ensure(! $pending, 'Pending migrations: '.implode(', ', $pending));
        $this->command($kernel, 'view:clear');
    }

    private function reopen(): void
    {
        foreach (['maintenance.php', 'down'] as $name) {
            $path = $this->root.'/storage/framework/'.$name;
            if (is_file($path)) {
                $this->ensure(unlink($path), 'Cannot remove maintenance flag.');
            }
        }
    }

    public function execute(string $secret, string $action): array
    {
        $key = $this->root.'/storage/framework/pdfpilot-recovery.key';
        $manual = is_file($key) && filemtime($key) > time() - 3600 && strlen($secret) >= 32
            && hash_equals(trim(file_get_contents($key)), $secret);
        if ($manual && $action === 'start') {
            return $this->start($this->root.'/storage/framework/update.zip', bin2hex(random_bytes(32)));
        }

        return $this->exclusive(function () use ($manual, $secret, $action): array {
            $state = $this->state();
            $this->ensure($manual || (($state['expires'] ?? 0) > time() && hash_equals($state['token'], hash('sha256', $secret))), 'Invalid or expired recovery key.');
            if (! $state || $this->summary($state)['done']) {
                if ($manual) {
                    match ($action) {
                        'migrate' => $this->migrate(),
                        'clear' => $this->clearCaches(),
                        'up' => $this->reopen(),
                        default => null,
                    };
                }

                return $state ? $this->summary($state) : ['done' => true, 'phase' => 'idle'];
            }
            if ($action === 'status') {
                return $this->summary($state);
            }
            $phase = $state['phase'];
            if ($action === 'rollback') {
                $this->ensure(in_array($phase, ['prepare', 'backup', 'maintenance', 'install', 'restore'], true), 'Database changes may have started. Resume migrations or recover the database and files together.');
                if ($phase === 'install') {
                    $state['phase'] = 'restore';
                    $state['offset'] = 0;
                } elseif ($phase !== 'restore') {
                    if ($phase === 'maintenance' && ! empty($state['ownsMaintenance'])) {
                        $this->reopen();
                    }
                    $state['phase'] = 'cancelled';
                }

                return $this->save($state);
            }
            $this->ensure($action === 'step', 'Resume or restore the active update first.');
            try {
                if ($phase !== 'restore' && empty($state['restoring'])) {
                    unset($state['error']);
                }
                switch ($phase) {
                    case 'prepare':
                    case 'install':
                    case 'restore':
                        if ($phase === 'restore') {
                            $state['restoring'] = true;
                        }
                        $this->batch($state, $this->directory.'/'.$state['id']);
                        break;
                    case 'backup':
                        $this->boot();
                        $this->ensure(config('app.maintenance.driver', 'file') === 'file' && ! app()->isDownForMaintenance(), 'Requires a live site with file maintenance mode.');
                        $backup = app(BackupService::class);
                        $existing = array_column($backup->listBackups(), 'name');
                        $backup->runBackup('db');
                        $created = array_filter($backup->listBackups(), fn (array $item): bool => $item['size'] > 0 && ! in_array($item['name'], $existing, true));
                        $this->ensure((bool) $created, 'Could not verify the database backup.');
                        $state['backup'] = reset($created)['name'];
                        $state['phase'] = 'maintenance';
                        break;
                    case 'maintenance':
                        $kernel = $this->boot();
                        if (empty($state['ownsMaintenance'])) {
                            $this->ensure(! app()->isDownForMaintenance(), 'Site already in maintenance mode.');
                            $state['ownsMaintenance'] = true;
                            $this->save($state);
                        }
                        $this->command($kernel, 'down', ['--retry' => 60]);
                        $state['phase'] = 'install';
                        break;
                    case 'migrate':
                        $this->migrate();
                        $state['phase'] = 'finish';
                        break;
                    case 'finish':
                        $this->clearCaches();
                        $this->reopen();
                        $state['phase'] = empty($state['restoring']) ? 'complete' : 'restored';
                        $state['expires'] = 0;
                        break;
                }
            } catch (Throwable $error) {
                error_log('PDFPilot update '.$phase.': '.$error->getMessage());
                $state['error'] = $error instanceof RuntimeException ? substr($error->getMessage(), 0, 250) : 'Step failed. Check the PHP error log.';
                if ($phase === 'install') {
                    $state['phase'] = 'restore';
                    $state['offset'] = 0;

                    return $this->save($state);
                }
                $this->save($state);
                throw new RuntimeException($state['error']);
            }

            return $this->save($state);
        });
    }
}
