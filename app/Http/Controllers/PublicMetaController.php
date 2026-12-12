<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ToolAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

        $urls = [
            url('/'),
            url('/pricing'),
            url('/privacy'),
            url('/terms'),
            url('/tools/scan-to-pdf'),
        ];

        foreach (config('pdftools.tools', []) as $slug => $tool) {
            if (is_array($tool) && $availability->isEnabled((string) $slug, $tool)) {
                $urls[] = url("/tools/{$slug}");
            }
        }

        $items = array_map(
            fn (string $loc): string => '  <url><loc>'.e($loc).'</loc></url>',
            array_unique($urls),
        );

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            .implode("\n", $items)."\n"
            ."</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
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
