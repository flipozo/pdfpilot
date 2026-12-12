<?php

namespace Tests\Feature;

use App\Pdf\Contracts\PdfTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ToolCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_config_contains_all_41_tools_with_valid_engines(): void
    {
        $tools = config('pdftools.tools');

        $this->assertCount(41, $tools);

        $freeCount = 0;
        $proCount = 0;

        foreach ($tools as $slug => $tool) {
            $this->assertArrayHasKey('engine', $tool, "Missing engine for {$slug}");
            $this->assertTrue(class_exists($tool['engine']), "Engine class missing for {$slug}");
            $this->assertTrue(
                is_subclass_of($tool['engine'], PdfTool::class),
                "Engine for {$slug} must implement PdfTool"
            );

            if ($tool['tier'] === 'pro') {
                $proCount++;
            } else {
                $freeCount++;
            }
        }

        $this->assertSame(25, $freeCount);
        $this->assertSame(16, $proCount);
    }

    public function test_home_and_static_pages_render_via_inertia(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('tools', 41)
            );

        $this->get('/tools/merge-pdf')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tools/Show')
                ->where('tool.slug', 'merge-pdf')
            );

        $this->get('/tools/scan-to-pdf')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('ScanToPdf'));

        $this->get('/privacy')->assertStatus(200)->assertInertia(fn (Assert $page) => $page->component('Privacy'));
        $this->get('/terms')->assertStatus(200)->assertInertia(fn (Assert $page) => $page->component('Terms'));
        $this->get('/pricing')->assertStatus(200)->assertInertia(fn (Assert $page) => $page->component('Pricing'));
    }
}
