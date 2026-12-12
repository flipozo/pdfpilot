@php
    $defaults = \App\Models\Setting::defaults();
    $analytics = array_merge($defaults['analytics'], (array) \App\Models\Setting::getValue('analytics', []));
    $gaId = trim((string) ($analytics['ga_measurement_id'] ?? ''));
    $customHead = (string) ($analytics['custom_head_code'] ?? '');
    $customBody = (string) ($analytics['custom_body_code'] ?? '');

    $adSettings = array_merge($defaults['ad_settings'], (array) \App\Models\Setting::getValue('ad_settings', []));
    $adsenseId = (! empty($adSettings['enabled'])) ? trim((string) ($adSettings['adsense_publisher_id'] ?? '')) : '';

    $seoSettings = array_merge($defaults['seo_settings'], (array) \App\Models\Setting::getValue('seo_settings', []));
    $seoPages = (array) \App\Models\Setting::getValue('seo_pages', $defaults['seo_pages']);
    $currentPath = '/'.ltrim(request()->getPathInfo(), '/');
    $matchedSeo = collect($seoPages)->first(fn ($p) => is_array($p) && ('/'.ltrim((string) ($p['path'] ?? ''), '/')) === $currentPath);
    $metaDescription = (string) ($matchedSeo['description'] ?? $seoSettings['default_description'] ?? '');
    $metaNoindex = ! empty($matchedSeo['noindex']);

    $languages = (array) \App\Models\Setting::getValue('languages', $defaults['languages']);
    $activeLang = collect($languages)->firstWhere('code', app()->getLocale());
    $dir = ! empty($activeLang['rtl']) ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}" data-type="software">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="page-type" content="software">
        <meta name="site-kind" content="software">
        <title inertia>{{ $matchedSeo['title'] ?? config('app.name', 'PDFTools') }}</title>
        <link rel="preconnect" href="https://fonts.cdnfonts.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.cdnfonts.com/css/graphik">
        @if ($metaDescription !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
        @if ($metaNoindex)
            <meta name="robots" content="noindex, nofollow">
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
