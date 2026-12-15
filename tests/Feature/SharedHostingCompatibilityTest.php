<?php

namespace Tests\Feature;

use App\Pdf\BinaryDetector;
use App\Pdf\Tools\CompressImage;
use App\Pdf\Tools\CreatePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SharedHostingCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_hosting_disables_binary_only_tools_and_keeps_pure_php_tools_enabled(): void
    {
        config()->set('pdftools.shared_hosting', true);

        $this->mock(BinaryDetector::class, function ($mock): void {
            $mock->shouldReceive('isSharedHosting')->andReturn(true);
            $mock->shouldReceive('hasBinary')->andReturn(false);
            $mock->shouldReceive('canRunProcesses')->andReturn(false);
        });

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(function (Assert $page): void {
                $tools = collect($page->toArray()['props']['tools']);
                $this->assertCount(32, $tools->where('enabled', true));
                $this->assertCount(24, config('pdftools.browser_tools'));
                $this->assertTrue($tools->firstWhere('slug', 'merge-pdf')['enabled']);
                $this->assertTrue($tools->firstWhere('slug', 'compress-image')['enabled']);
                $this->assertTrue($tools->firstWhere('slug', 'pdf-to-text')['enabled']);
                $this->assertFalse($tools->firstWhere('slug', 'ocr-pdf')['enabled']);
                foreach (config('pdftools.browser_tools') as $slug) {
                    $this->assertTrue($tools->firstWhere('slug', $slug)['enabled'], $slug);
                }
            });

        $this->get('/tools/ocr-pdf')->assertStatus(404);
        $this->get('/tools/merge-pdf')->assertStatus(200);
    }

    public function test_gd_image_fallback_and_dompdf_work_without_external_binaries(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not loaded.');
        }

        config()->set('pdftools.shared_hosting', true);
        config()->set('pdftools.pdf_driver', 'dompdf');

        $this->mock(BinaryDetector::class, function ($mock): void {
            $mock->shouldReceive('isSharedHosting')->andReturn(true);
            $mock->shouldReceive('hasBinary')->andReturn(false);
            $mock->shouldReceive('canRunProcesses')->andReturn(false);
        });

        $workDir = storage_path('app/tmp/test-shared-hosting');
        File::ensureDirectoryExists($workDir);

        $img = imagecreatetruecolor(20, 20);
        $inPng = $workDir.DIRECTORY_SEPARATOR.'sample.png';
        imagepng($img, $inPng);
        imagedestroy($img);

        $outImg = app(CompressImage::class)->handle([$inPng], ['quality' => 75], $workDir);
        $this->assertFileExists($outImg);
        $this->assertGreaterThan(0, filesize($outImg));

        $outPdf = app(CreatePdf::class)->handle([], ['text' => 'Hello Shared Hosting'], $workDir);
        $this->assertFileExists($outPdf);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($outPdf));

        File::deleteDirectory($workDir);
    }
}
