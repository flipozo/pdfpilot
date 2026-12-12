<?php

namespace Tests\Feature;

use App\Services\InstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    private bool $hadLockFile = false;

    private ?string $originalLockContents = null;

    protected function setUp(): void
    {
        parent::setUp();

        $lockPath = storage_path('installed');
        $this->hadLockFile = is_file($lockPath);
        if ($this->hadLockFile) {
            $this->originalLockContents = File::get($lockPath);
            File::delete($lockPath);
        }
    }

    protected function tearDown(): void
    {
        $lockPath = storage_path('installed');
        if ($this->hadLockFile && $this->originalLockContents !== null) {
            File::put($lockPath, $this->originalLockContents);
        } elseif (is_file($lockPath)) {
            File::delete($lockPath);
        }

        parent::tearDown();
    }

    public function test_uninstalled_requests_redirect_to_install_page(): void
    {
        config(['app.installer_test' => true]);

        $this->get('/')
            ->assertRedirect(route('install.index'));
    }

    public function test_install_page_renders_requirements_and_defaults(): void
    {
        $this->get('/install')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Install/Index')
                ->has('requirements.php_version')
                ->has('requirements.extensions')
                ->has('requirements.permissions')
                ->has('defaults.app_url')
            );
    }

    public function test_test_database_endpoint_validates_and_checks_sqlite_connection(): void
    {
        $this->postJson('/install/test-db', [
            'db_connection' => 'sqlite',
            'db_database' => ':memory:',
        ])->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_install_routes_return_404_when_already_installed(): void
    {
        File::put(storage_path('installed'), '{}');

        $this->get('/install')->assertNotFound();
        $this->postJson('/install/test-db', [])->assertNotFound();
        $this->postJson('/install', [])->assertNotFound();
    }

    public function test_install_store_validates_and_invokes_installer_service(): void
    {
        $mock = Mockery::mock(InstallerService::class)->makePartial();
        $mock->shouldReceive('isInstalled')->once()->andReturn(false);
        $mock->shouldReceive('install')->once()->with(Mockery::on(function (array $data): bool {
            return $data['app_name'] === 'PDFTools'
                && $data['hosting_mode'] === 'shared'
                && $data['db_connection'] === 'sqlite'
                && $data['admin_email'] === 'admin@example.com';
        }));

        $this->app->instance(InstallerService::class, $mock);

        $this->postJson('/install', [
            'app_name' => 'PDFTools',
            'app_url' => 'https://example.com',
            'hosting_mode' => 'shared',
            'db_connection' => 'sqlite',
            'db_database' => 'database.sqlite',
            'admin_name' => 'Admin',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'secret1234',
        ])->assertOk()
            ->assertJson(['ok' => true, 'redirect' => '/']);
    }
}
