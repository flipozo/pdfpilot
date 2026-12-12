<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Admin - {{ config('app.name', 'PDFTools') }}</title>
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="antialiased">
        <div
            id="admin-app"
            data-props='@json(["stats" => $stats, "recentJobs" => $recentJobs])'
        ></div>
    </body>
</html>
