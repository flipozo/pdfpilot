<?php

namespace App\Services;

use App\Models\User;
use App\Pdf\BinaryDetector;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Spatie\Permission\Models\Role;
use Throwable;

class InstallerService
{
    public function __construct(protected BinaryDetector $detector) {}

    public function isInstalled(): bool
    {
        return is_file($this->lockFilePath());
    }

    public function lockFilePath(): string
    {
        return storage_path('installed');
    }

    /**
     * @return array{
     *     php_version: string,
     *     php_ok: bool,
     *     extensions: array<string, bool>,
     *     permissions: array<string, bool>,
     *     binaries: array<string, bool>,
     *     all_passed: bool
     * }
     */
    public function requirements(): array
    {
        $phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');

        $extensions = [
            'pdo' => extension_loaded('pdo'),
            'pdo_mysql' => extension_loaded('pdo_mysql'),
            'pdo_sqlite' => extension_loaded('pdo_sqlite'),
            'mbstring' => extension_loaded('mbstring'),
            'openssl' => extension_loaded('openssl'),
            'tokenizer' => extension_loaded('tokenizer'),
            'xml' => extension_loaded('xml'),
            'ctype' => extension_loaded('ctype'),
            'json' => extension_loaded('json'),
            'fileinfo' => extension_loaded('fileinfo'),
            'gd' => extension_loaded('gd'),
            'zip' => extension_loaded('zip'),
        ];

        $envTarget = is_file(base_path('.env')) ? base_path('.env') : base_path();

        $permissions = [
            'storage' => is_writable(storage_path()),
            'storage/framework' => is_writable(storage_path('framework')),
            'storage/logs' => is_writable(storage_path('logs')),
            'bootstrap/cache' => is_writable(base_path('bootstrap/cache')),
            '.env' => is_writable($envTarget),
        ];

        $binaries = [
            'qpdf' => $this->detector->hasBinary('qpdf'),
            'gs' => $this->detector->hasBinary('gs'),
            'pdftoppm' => $this->detector->hasBinary('pdftoppm'),
            'magick' => $this->detector->hasBinary('magick'),
            'soffice' => $this->detector->hasBinary('soffice'),
            'python' => $this->detector->hasBinary('python'),
        ];

        $requiredExtensionsOk = collect($extensions)
            ->except(['pdo_mysql', 'pdo_sqlite'])
            ->every(fn (bool $loaded): bool => $loaded)
            && ($extensions['pdo_mysql'] || $extensions['pdo_sqlite']);

        $permissionsOk = collect($permissions)->every(fn (bool $writable): bool => $writable);

        return [
            'php_version' => PHP_VERSION,
            'php_ok' => $phpOk,
            'extensions' => $extensions,
            'permissions' => $permissions,
            'binaries' => $binaries,
            'all_passed' => $phpOk && $requiredExtensionsOk && $permissionsOk,
        ];
    }

    /**
     * @param  array{
     *     db_connection: string,
     *     db_host?: string|null,
     *     db_port?: string|int|null,
     *     db_database: string,
     *     db_username?: string|null,
     *     db_password?: string|null
     * }  $db
     */
    public function testDatabaseConnection(array $db): void
    {
        if ($db['db_connection'] === 'sqlite') {
            $path = $this->resolveSqlitePath($db['db_database']);
            if ($path !== ':memory:') {
                File::ensureDirectoryExists(dirname($path));
                if (! is_file($path)) {
                    touch($path);
                }
            }

            new PDO('sqlite:'.$path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            return;
        }

        $host = (string) ($db['db_host'] ?? '127.0.0.1');
        $port = (string) ($db['db_port'] ?? '3306');
        $database = $db['db_database'];
        $username = (string) ($db['db_username'] ?? 'root');
        $password = (string) ($db['db_password'] ?? '');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }

    /**
     * @param  array{
     *     app_name: string,
     *     app_url: string,
     *     hosting_mode: string,
     *     db_connection: string,
     *     db_host?: string|null,
     *     db_port?: string|int|null,
     *     db_database: string,
     *     db_username?: string|null,
     *     db_password?: string|null,
     *     admin_name: string,
     *     admin_email: string,
     *     admin_password: string
     * }  $data
     */
    public function install(array $data): void
    {
        $this->testDatabaseConnection($data);

        $isSharedHosting = $data['hosting_mode'] === 'shared';
        $appKey = $this->resolveOrGenerateAppKey();
        $dbDatabase = $data['db_connection'] === 'sqlite'
            ? $this->resolveSqlitePath($data['db_database'])
            : $data['db_database'];

        $this->writeEnv([
            'APP_NAME' => $data['app_name'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_KEY' => $appKey,
            'APP_URL' => rtrim($data['app_url'], '/'),
            'DB_CONNECTION' => $data['db_connection'],
            'DB_HOST' => (string) ($data['db_host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($data['db_port'] ?? '3306'),
            'DB_DATABASE' => $dbDatabase,
            'DB_USERNAME' => (string) ($data['db_username'] ?? ''),
            'DB_PASSWORD' => (string) ($data['db_password'] ?? ''),
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'database',
            'CACHE_STORE' => 'database',
            'PDFTOOLS_SHARED_HOSTING' => $isSharedHosting ? 'true' : 'false',
        ]);

        $this->applyRuntimeDatabaseConfig($data, $dbDatabase);

        Artisan::call('migrate', ['--force' => true]);

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('user', 'web');

        $admin = User::query()->updateOrCreate(
            ['email' => $data['admin_email']],
            [
                'name' => $data['admin_name'],
                'password' => $data['admin_password'],
            ],
        );
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->syncRoles(['admin']);

        try {
            Artisan::call('storage:link');
        } catch (Throwable) {
            // Shared hosting may disable symlink(); storage/app/tmp works without public symlink.
        }

        File::put(
            $this->lockFilePath(),
            (string) json_encode([
                'installed_at' => now()->toIso8601String(),
                'app_url' => rtrim($data['app_url'], '/'),
            ], JSON_PRETTY_PRINT),
        );
    }

    /**
     * @param  array<string, string>  $updates
     */
    public function writeEnv(array $updates): bool
    {
        $envPath = base_path('.env');
        $envExists = is_file($envPath);
        $sourcePath = $envExists ? $envPath : base_path('.env.example');
        $originalContent = is_file($sourcePath) ? File::get($sourcePath) : '';
        $content = $originalContent;

        foreach ($updates as $key => $value) {
            $formatted = $this->formatEnvValue($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            if (preg_match($pattern, $content)) {
                $content = (string) preg_replace($pattern, "{$key}={$formatted}", $content);
            } else {
                $content = rtrim($content, "\r\n")."\n{$key}={$formatted}\n";
            }
        }

        if ($envExists && $content === $originalContent) {
            return false;
        }

        File::put($envPath, $content);

        return true;
    }

    protected function resolveOrGenerateAppKey(): string
    {
        $envPath = base_path('.env');
        if (is_file($envPath)) {
            $content = File::get($envPath);
            if (preg_match('/^APP_KEY=(.+)$/m', $content, $matches)) {
                $existing = trim($matches[1], " \t\n\r\0\x0B\"'");
                if ($existing !== '') {
                    return $existing;
                }
            }
        }

        return 'base64:'.base64_encode(random_bytes(32));
    }

    protected function resolveSqlitePath(string $database): string
    {
        if ($database === ':memory:') {
            return ':memory:';
        }

        if (str_starts_with($database, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $database) === 1) {
            return $database;
        }

        return database_path($database !== '' ? $database : 'database.sqlite');
    }

    protected function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\]/', $value) === 1) {
            return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function applyRuntimeDatabaseConfig(array $data, string $dbDatabase): void
    {
        $connection = (string) $data['db_connection'];
        config(['database.default' => $connection]);

        if ($connection === 'sqlite') {
            config(['database.connections.sqlite.database' => $dbDatabase]);
        } else {
            config([
                'database.connections.mysql.host' => (string) ($data['db_host'] ?? '127.0.0.1'),
                'database.connections.mysql.port' => (string) ($data['db_port'] ?? '3306'),
                'database.connections.mysql.database' => $dbDatabase,
                'database.connections.mysql.username' => (string) ($data['db_username'] ?? ''),
                'database.connections.mysql.password' => (string) ($data['db_password'] ?? ''),
            ]);
        }

        DB::purge($connection);
        DB::reconnect($connection);
    }
}
