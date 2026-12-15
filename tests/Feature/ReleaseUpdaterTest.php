<?php

namespace Tests\Feature;

use App\Services\ReleaseUpdater;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ReleaseUpdaterTest extends TestCase
{
    private string $root;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = storage_path('framework/testing/release-'.bin2hex(random_bytes(8)));
        $this->key = bin2hex(random_bytes(32));
        foreach (['bootstrap/cache', 'storage/framework', 'routes'] as $dir) {
            File::ensureDirectoryExists($this->root.'/'.$dir);
        }
        file_put_contents($this->root.'/composer.lock', 'locked');
        file_put_contents($this->root.'/routes/web.php', 'old');
        file_put_contents($this->root.'/.env', 'private');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function package(array $extra = []): string
    {
        $zip = new ZipArchive;
        $path = $this->root.'/update.zip';
        $zip->open($path, ZipArchive::CREATE);
        $files = [
            'VERSION' => '0.0.4', 'routes/web.php' => 'new',
            'app/Http/Controllers/Admin/AdminDashboardController.php' => 'controller',
            'public/build/manifest.json' => '{}',
            ...$extra,
        ];
        $hashes = [];
        foreach ($files as $file => $content) {
            $hashes[$file] = hash('sha256', $content);
            $zip->addFromString($file, $content);
        }
        $zip->addFromString('release.json', json_encode(['version' => '0.0.4', 'composer' => hash('sha256', 'locked'), 'files' => $hashes]));
        $zip->close();

        return $path;
    }

    public function test_staging_is_resumable_and_cancellation_leaves_live_files_alone(): void
    {
        $files = [];
        foreach (range(1, 80) as $i) {
            $files['resources/file'.$i] = 'test';
        }
        $updater = new ReleaseUpdater($this->root);
        $updater->start($this->package($files), $this->key);
        $this->assertSame('prepare', $updater->execute($this->key, 'step')['phase']);
        $updater = new ReleaseUpdater($this->root);
        $this->assertSame('backup', $updater->execute($this->key, 'step')['phase']);
        $this->assertSame('cancelled', $updater->execute($this->key, 'rollback')['phase']);
        $this->assertSame('old', file_get_contents($this->root.'/routes/web.php'));
        $this->assertFileDoesNotExist($this->root.'/storage/framework/down');
        $this->assertSame('private', file_get_contents($this->root.'/.env'));
    }

    public function test_protected_paths_are_rejected_before_installation(): void
    {
        foreach (['.env', 'public/uploads/file', 'storage/data', 'app/../index.php', 'vendor/autoload.php'] as $path) {
            try {
                (new ReleaseUpdater($this->root))->start($this->package([$path => 'bad']), $this->key);
                $this->fail('Unsafe release accepted');
            } catch (RuntimeException $exception) {
                $this->assertSame('Unexpected package path.', $exception->getMessage());
            }
            unlink($this->root.'/update.zip');
        }
    }

    public function test_invalid_recovery_key_cannot_advance_update(): void
    {
        $updater = new ReleaseUpdater($this->root);
        $updater->start($this->package(), $this->key);
        $this->expectException(RuntimeException::class);
        $updater->execute(str_repeat('a', 64), 'step');
    }

    public function test_broken_staging_triggers_file_recovery_before_migrations(): void
    {
        $updater = new ReleaseUpdater($this->root);
        $updater->start($this->package(), $this->key);
        $this->assertSame('backup', $updater->execute($this->key, 'step')['phase']);
        $dir = $this->root.'/storage/framework/pdfpilot-updates';
        $state = json_decode(file_get_contents($dir.'/state.json'), true);
        $state['phase'] = 'install';
        file_put_contents($dir.'/state.json', json_encode($state));
        file_put_contents($dir.'/'.$state['id'].'/new/public/build/manifest.json', 'corrupted');
        file_put_contents($this->root.'/storage/framework/down', '{}');
        $this->assertSame('restore', $updater->execute($this->key, 'step')['phase']);
        $this->assertSame('finish', $updater->execute($this->key, 'step')['phase']);
        $this->assertSame('restored', $updater->execute($this->key, 'step')['phase']);
        $this->assertSame('old', file_get_contents($this->root.'/routes/web.php'));
        $this->assertFileDoesNotExist($this->root.'/VERSION');
        $this->assertFileDoesNotExist($this->root.'/storage/framework/down');
    }
}
