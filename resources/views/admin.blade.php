<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Admin - {{ config('app.name', 'PDFTools') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap">
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="antialiased">
        <div
            id="admin-app"
            data-props="{{ json_encode(['stats' => $stats, 'recentJobs' => $recentJobs, 'users' => $users, 'settings' => $settings, 'toolsCatalog' => $toolsCatalog, 'sales' => $sales, 'content' => $content, 'mediaItems' => $mediaItems, 'backups' => $backups, 'doctor' => $doctor, 'auditLogs' => $auditLogs, 'adminUser' => $adminUser]) }}"
        ></div>
    </body>
</html>
