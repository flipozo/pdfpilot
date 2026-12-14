@php
    $defaults = \App\Models\Setting::defaults();
    $analytics = array_merge($defaults['analytics'], (array) \App\Models\Setting::getValue('analytics', []));
    $gaId = trim((string) ($analytics['ga_measurement_id'] ?? ''));
    $customHead = (string) ($analytics['custom_head_code'] ?? '');
    $customBody = (string) ($analytics['custom_body_code'] ?? '');

    $adSettings = array_merge($defaults['ad_settings'], (array) \App\Models\Setting::getValue('ad_settings', []));
    $adsenseId = (! empty($adSettings['enabled'])) ? trim((string) ($adSettings['adsense_publisher_id'] ?? '')) : '';

    $seoSettings = array_merge($defaults['seo_settings'], (array) \App\Models\Setting::getValue('seo_settings', []));
    $appearance = array_merge($defaults['appearance'], (array) \App\Models\Setting::getValue('appearance', []));
    $seoPages = (array) \App\Models\Setting::getValue('seo_pages', $defaults['seo_pages']);
    $currentPath = '/'.ltrim(request()->getPathInfo(), '/');
    $matchedSeo = collect($seoPages)->first(fn ($p) => is_array($p) && ('/'.ltrim((string) ($p['path'] ?? ''), '/')) === $currentPath);
    $metaDescription = (string) ($matchedSeo['description'] ?? $seoSettings['default_description'] ?? '');
    $metaNoindex = ! empty($matchedSeo['noindex']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr" data-type="software">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="page-type" content="software">
        <meta name="site-kind" content="software">
        <meta name="application-name" content="{{ $appearance['brand_name'] }}">
        <title inertia>{{ $matchedSeo['title'] ?? $appearance['brand_name'] }}</title>
        @if (! empty($appearance['favicon_url']))
            <link rel="icon" href="{{ $appearance['favicon_url'] }}">
        @endif
        @if ($metaDescription !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
        @if ($metaNoindex)
            <meta name="robots" content="noindex, nofollow">
        @endif
        @if (! empty($seoSettings['google_verification']))
            <meta name="google-site-verification" content="{{ $seoSettings['google_verification'] }}">
        @endif
        @if (! empty($seoSettings['bing_verification']))
            <meta name="msvalidate.01" content="{{ $seoSettings['bing_verification'] }}">
        @endif
        @if (! empty($seoSettings['yandex_verification']))
            <meta name="yandex-verification" content="{{ $seoSettings['yandex_verification'] }}">
        @endif
        @if (! empty($seoSettings['pinterest_verification']))
            <meta name="p:domain_verify" content="{{ $seoSettings['pinterest_verification'] }}">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
        @if ($gaId !== '')
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaId) }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', @js($gaId));
            </script>
        @endif
        @if ($adsenseId !== '')
            <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ urlencode($adsenseId) }}" crossorigin="anonymous"></script>
        @endif
        {!! $customHead !!}
    </head>
    <body class="antialiased">
        @inertia
        {!! $customBody !!}
    </body>
</html>
