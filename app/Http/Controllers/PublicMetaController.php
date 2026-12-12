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

        $sitemap = Sitemap::create()
            ->add(Url::create(url('/'))->setPriority(1.0))
            ->add(Url::create(url('/pricing')))
            ->add(Url::create(url('/blog')))
            ->add(Url::create(url('/faq')))
            ->add(Url::create(url('/contact')))
            ->add(Url::create(url('/privacy')))
            ->add(Url::create(url('/terms')))
            ->add(Url::create(url('/tools/scan-to-pdf')));

        foreach (config('pdftools.tools', []) as $slug => $tool) {
            if (is_array($tool) && $availability->isEnabled((string) $slug, $tool)) {
                $sitemap->add(Url::create(url("/tools/{$slug}")));
            }
        }

        Page::query()->where('is_published', true)->get(['slug', 'updated_at'])->each(function (Page $page) use ($sitemap): void {
            $tag = Url::create(url("/p/{$page->slug}"));
            if ($page->updated_at) {
                $tag->setLastModificationDate($page->updated_at);
            }
            $sitemap->add($tag);
        });

        BlogPost::query()->where('is_published', true)->get(['slug', 'updated_at'])->each(function (BlogPost $post) use ($sitemap): void {
            $tag = Url::create(url("/blog/{$post->slug}"));
            if ($post->updated_at) {
                $tag->setLastModificationDate($post->updated_at);
            }
            $sitemap->add($tag);
        });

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
