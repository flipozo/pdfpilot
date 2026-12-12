@php
    $analytics = array_merge(\App\Models\Setting::defaults()['analytics'], (array) \App\Models\Setting::getValue('analytics', []));
    $gaId = trim((string) ($analytics['ga_measurement_id'] ?? ''));
    $customHead = (string) ($analytics['custom_head_code'] ?? '');
    $customBody = (string) ($analytics['custom_body_code'] ?? '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ config('app.name', 'PDFTools') }}</title>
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
        {!! $customHead !!}
    </head>
    <body class="antialiased">
        @inertia
        {!! $customBody !!}
    </body>
</html>
