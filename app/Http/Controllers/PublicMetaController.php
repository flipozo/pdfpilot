<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Setting;
use App\Services\ToolAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class PublicMetaController extends Controller
{
    public function robots(): Response
    {
        $seo = array_merge(
            Setting::defaults()['seo_settings'],
            (array) Setting::getValue('seo_settings', []),
        );

        $content = (string) ($seo['robots_txt'] ?? "User-agent: *\nAllow: /\n");

        if (! empty($seo['sitemap_enabled']) && ! str_contains($content, 'Sitemap:')) {
            $content = rtrim($content)."\nSitemap: ".url('/sitemap.xml')."\n";
        }

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function adsTxt(): Response
    {
        $ads = array_merge(
            Setting::defaults()['ad_settings'],
            (array) Setting::getValue('ad_settings', []),
        );

        return response((string) ($ads['ads_txt'] ?? ''), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(ToolAvailability $availability): Response
    {
        $seo = array_merge(
            Setting::defaults()['seo_settings'],
            (array) Setting::getValue('seo_settings', []),
        );

        abort_if(empty($seo['sitemap_enabled']), 404);

        $defaultPriority = (float) ($seo['sitemap_default_priority'] ?? 0.8);
        $defaultFreq = (string) ($seo['sitemap_default_changefreq'] ?? 'weekly');
        $excluded = collect(preg_split('/\r\n|\r|\n/', (string) ($seo['sitemap_excluded_paths'] ?? '')) ?: [])
            ->map(fn (string $p): string => '/'.ltrim(trim($p), '/'))
            ->filter(fn (string $p): bool => $p !== '/')
            ->values()
            ->all();

        $addUrl = function (Sitemap $sitemap, string $path, ?float $priority = null, mixed $lastMod = null) use ($excluded, $defaultPriority, $defaultFreq): void {
            $normalized = '/'.ltrim($path, '/');
            if ($normalized !== '/' && in_array($normalized, $excluded, true)) {
                return;
            }
            $tag = Url::create(url($normalized))
                ->setPriority($priority ?? $defaultPriority)
                ->setChangeFrequency($defaultFreq);
            if ($lastMod) {
                $tag->setLastModificationDate($lastMod);
            }
            $sitemap->add($tag);
        };

        $sitemap = Sitemap::create();
        $addUrl($sitemap, '/', 1.0);
        foreach (['/pricing', '/blog', '/faq', '/contact', '/privacy', '/terms', '/tools/scan-to-pdf'] as $staticPath) {
            $addUrl($sitemap, $staticPath);
        }

        if (! empty($seo['sitemap_include_tools'])) {
            foreach (config('pdftools.tools', []) as $slug => $tool) {
                if (is_array($tool) && $availability->isEnabled((string) $slug, $tool)) {
                    $addUrl($sitemap, "/tools/{$slug}", 0.9);
                }
            }
        }

        if (! empty($seo['sitemap_include_pages'])) {
            Page::query()->where('is_published', true)->get(['slug', 'updated_at'])->each(function (Page $page) use ($sitemap, $addUrl): void {
                $addUrl($sitemap, "/p/{$page->slug}", null, $page->updated_at);
            });
        }

        if (! empty($seo['sitemap_include_blog'])) {
            BlogPost::query()->where('is_published', true)->get(['slug', 'updated_at'])->each(function (BlogPost $post) use ($sitemap, $addUrl): void {
                $addUrl($sitemap, "/blog/{$post->slug}", null, $post->updated_at);
            });
        }

        return response($sitemap->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function switchLocale(Request $request, string $code): RedirectResponse
    {
        $languages = Setting::getValue('languages', Setting::defaults()['languages']);
        $valid = collect(is_array($languages) ? $languages : [])
            ->contains(fn ($lang): bool => is_array($lang) && ($lang['code'] ?? '') === $code && ! empty($lang['enabled']));

        if ($valid) {
            $request->session()->put('locale', $code);
        }

        return back();
    }
}
